<?php

namespace App\Http\Controllers;

use App\Mail\PaymentConfirmationMail;
use App\Models\Payment;
use App\Services\XenditService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * SubscriptionController
 *
 * Handles subscription lifecycle:
 * - Status checks and trial management
 * - Invoice creation (Xendit)
 * - Webhook handling for payment confirmation
 * - Billing history
 * - Plan upgrades and renewals
 * - Cancellation
 */
class SubscriptionController extends Controller
{
    public function __construct(
        private XenditService $xendit
    ) {}

    /*
    |--------------------------------------------------------------------------
    | Status
    |--------------------------------------------------------------------------
    */

    /**
     * Get current subscription status with full details.
     */
    public function status(Request $request): JsonResponse
    {
        $user = Auth::user();
        $org = $user->org;

        if (! $org) {
            return response()->json(['success' => false, 'error' => 'No organization found'], 404);
        }

        $status = $org->subscription_status ?? 'trial';
        $trialEndsAt = $org->trial_ends_at ? Carbon::parse($org->trial_ends_at) : null;
        $paidUntil = $org->paid_until ? Carbon::parse($org->paid_until) : null;
        $now = Carbon::now();

        $daysRemaining = null;
        $isExpired = false;
        $effectiveStatus = $status;

        switch ($status) {
            case 'trial':
                if ($trialEndsAt) {
                    $daysRemaining = max(0, (int) ceil($now->diffInDays($trialEndsAt, false)));
                    if ($daysRemaining <= 0) {
                        $effectiveStatus = 'expired';
                        $isExpired = true;
                        $daysRemaining = 0;
                    }
                } else {
                    $daysRemaining = 14;
                }
                break;

            case 'active':
                if ($paidUntil) {
                    $daysRemaining = max(0, (int) ceil($now->diffInDays($paidUntil, false)));
                    if ($daysRemaining <= 0) {
                        $effectiveStatus = 'past_due';
                        $daysRemaining = 0;
                    }
                } else {
                    $daysRemaining = null; // Indefinitely active
                }
                break;

            case 'expired':
                $isExpired = true;
                $daysRemaining = 0;
                break;

            case 'cancelled':
                // Cancelled but paid_until still in the future — allow access until then
                if ($paidUntil && $paidUntil->isFuture()) {
                    $daysRemaining = max(0, (int) ceil($now->diffInDays($paidUntil, false)));
                    $isExpired = false;
                } else {
                    $isExpired = true;
                    $daysRemaining = 0;
                }
                break;

            case 'past_due':
                // 7-day grace period after paid_until
                if ($paidUntil) {
                    $graceEnds = $paidUntil->copy()->addDays(7);
                    $graceDaysLeft = max(0, (int) $now->diffInDays($graceEnds, false));
                    if ($graceDaysLeft <= 0) {
                        // Grace period over — block access
                        $effectiveStatus = 'expired';
                        $isExpired = true;
                        $daysRemaining = 0;
                    } else {
                        // Still in grace period — allow access but warn
                        $daysRemaining = $graceDaysLeft;
                    }
                } else {
                    // No paid_until date — shouldn't be past_due, block
                    $isExpired = true;
                    $daysRemaining = 0;
                }
                break;

            case 'pending':
                // Registered with paid plan but hasn't completed payment — block access
                $isExpired = true;
                $daysRemaining = 0;
                break;
        }

        // Get last payment info
        $lastPayment = Payment::where('org_id', $org->id)
            ->where('status', 'paid')
            ->latest('paid_at')
            ->first();

        // Determine if org was ever a paid subscriber (has paid_until or a paid payment)
        $wasPaid = $paidUntil !== null || $lastPayment !== null;
        $isPastDue = $effectiveStatus === 'past_due';

        return response()->json([
            'success' => true,
            'data' => [
                'status' => $effectiveStatus,
                'original_status' => $status,
                'plan' => $org->plan,
                'trial_ends_at' => $trialEndsAt?->toDateString(),
                'paid_until' => $paidUntil?->toDateString(),
                'days_remaining' => $daysRemaining,
                'is_expired' => $isExpired,
                'is_trial' => $status === 'trial',
                'is_active' => in_array($effectiveStatus, ['active', 'trial']),
                'is_pending' => $status === 'pending',
                'is_past_due' => $isPastDue,
                'was_paid' => $wasPaid,
                'can_use_app' => ! $isExpired && ! $isPastDue ? true : ($isPastDue ? true : false),
                'show_trial_banner' => $status === 'trial' && ! $isExpired,
                'show_past_due_banner' => $isPastDue,
                'show_expired_overlay' => $isExpired,
                'urgency' => $this->getUrgencyLevel($daysRemaining),
                'payment_configured' => $this->xendit->isConfigured(),
                'last_payment' => $lastPayment ? [
                    'amount' => $lastPayment->formatted_amount,
                    'date' => $lastPayment->paid_at?->toDateString(),
                    'method' => $lastPayment->payment_method,
                ] : null,
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Checkout (Create Payment Session)
    |--------------------------------------------------------------------------
    */

    /**
     * Create a Xendit Invoice for subscription payment.
     */
    public function checkout(Request $request): JsonResponse
    {
        $request->validate([
            'plan' => 'required|string|in:basic,growth',
            'months' => 'integer|min:1|max:12',
            'type' => 'string|in:new,renewal,upgrade',
        ]);

        $user = Auth::user();
        $org = $user->org;
        $plan = $request->input('plan');
        $months = $request->input('months', 1);
        $type = $request->input('type', 'new');

        // Determine payment type automatically
        if ($org->subscription_status === 'active' && $org->plan !== $plan) {
            $type = 'upgrade';
        } elseif ($org->subscription_status === 'active' || $org->subscription_status === 'past_due') {
            $type = 'renewal';
        }

        // Expire any existing pending checkouts for this org+plan to prevent duplicates
        Payment::where('org_id', $org->id)
            ->where('status', 'pending')
            ->where('created_at', '<', now()->subMinutes(5))
            ->update(['status' => 'expired']);

        // If there's a very recent pending checkout for the same plan, reuse it
        $recentPending = Payment::where('org_id', $org->id)
            ->where('plan', $plan)
            ->where('status', 'pending')
            ->where('created_at', '>=', now()->subMinutes(5))
            ->first();

        if ($recentPending && $recentPending->checkout_session_id && $this->xendit->isConfigured()) {
            $existingInvoice = $this->xendit->getInvoice($recentPending->checkout_session_id);
            if ($existingInvoice && in_array($existingInvoice['status'] ?? '', ['PENDING', 'UNPAID'])) {
                return response()->json([
                    'success' => true,
                    'data' => [
                        'checkout_url' => $existingInvoice['invoice_url'] ?? null,
                        'invoice_id' => $recentPending->checkout_session_id,
                        'payment_id' => $recentPending->id,
                        'plan' => $plan,
                        'amount' => $recentPending->formatted_amount,
                        'months' => $months,
                        'mode' => 'xendit',
                        'reused' => true,
                    ],
                ]);
            }
        }

        // Check if Xendit is configured
        if (! $this->xendit->isConfigured()) {
            // Fallback: Create payment record in pending state and return instructions
            $payment = Payment::create([
                'org_id' => $org->id,
                'plan' => $plan,
                'amount' => Config::get("plans.plans.{$plan}.price", 0) * $months,
                'currency' => 'PHP',
                'months' => $months,
                'status' => 'pending',
                'type' => $type,
                'provider' => 'manual',
            ]);

            return response()->json([
                'success' => true,
                'data' => [
                    'payment_id' => $payment->id,
                    'plan' => $plan,
                    'amount' => $payment->formatted_amount,
                    'mode' => 'manual',
                    'instructions' => 'Xendit is not yet configured. Please contact support to complete your payment.',
                    'support_email' => 'support@gosevia.com',
                ],
            ]);
        }

        // Create Xendit invoice
        $result = $this->xendit->createInvoice($org, $plan, $months, $type);

        if (! $result['success']) {
            return response()->json([
                'success' => false,
                'error' => 'Failed to create payment session',
                'message' => $result['error'] ?? 'Please try again or contact support.',
            ], 500);
        }

        // Create local payment record linked to Xendit invoice
        $planPrice = Config::get("plans.plans.{$plan}.price", 0);
        $payment = Payment::create([
            'org_id' => $org->id,
            'plan' => $plan,
            'amount' => $planPrice * $months,
            'currency' => 'PHP',
            'months' => $months,
            'status' => 'pending',
            'type' => $type,
            'provider' => 'xendit',
            'checkout_session_id' => $result['invoice_id'],
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'checkout_url' => $result['checkout_url'],
                'invoice_id' => $result['invoice_id'],
                'payment_id' => $payment->id,
                'plan' => $plan,
                'amount' => $payment->formatted_amount,
                'months' => $months,
                'mode' => 'xendit',
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Verify Payment (Client-side callback)
    |--------------------------------------------------------------------------
    */

    /**
     * Verify a payment after client-side redirect.
     * Called by frontend after returning from Xendit invoice page.
     */
    public function verifyPayment(Request $request): JsonResponse
    {
        $request->validate([
            'invoice_id' => 'required|string',
        ]);

        $invoiceId = $request->input('invoice_id');
        $org = Auth::user()->org;

        // Find the local payment record scoped to the authenticated user's org
        $payment = Payment::where('checkout_session_id', $invoiceId)
            ->where('org_id', $org->id)
            ->first();

        if (! $payment) {
            return response()->json([
                'success' => false,
                'error' => 'Payment not found',
            ], 404);
        }

        // If already processed, return current status
        if ($payment->status === 'paid') {
            return response()->json([
                'success' => true,
                'data' => [
                    'status' => 'paid',
                    'plan' => $payment->plan,
                    'already_processed' => true,
                ],
            ]);
        }

        // Check with Xendit
        if ($this->xendit->isConfigured()) {
            $invoice = $this->xendit->getInvoice($invoiceId);

            if ($invoice) {
                $invoiceStatus = $invoice['status'] ?? 'PENDING';

                if (in_array($invoiceStatus, ['PAID', 'SETTLED'])) {
                    // Payment was made — process it
                    $xenditPaymentId = $invoice['payment_id'] ?? null;
                    $paymentMethod = $invoice['payment_method'] ?? $invoice['payment_channel'] ?? null;

                    $this->activateSubscription($payment, $xenditPaymentId, $paymentMethod);

                    return response()->json([
                        'success' => true,
                        'data' => [
                            'status' => 'paid',
                            'plan' => $payment->plan,
                            'paid_until' => $payment->org->paid_until?->toDateString(),
                        ],
                    ]);
                }

                if ($invoiceStatus === 'EXPIRED') {
                    $payment->markAsExpired();

                    return response()->json([
                        'success' => true,
                        'data' => ['status' => 'expired'],
                    ]);
                }
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'status' => $payment->status,
                'message' => 'Payment is still being processed. It may take a few moments.',
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Webhook (Xendit server-to-server callback)
    |--------------------------------------------------------------------------
    */

    /**
     * Handle Xendit webhook (invoice callback).
     * This endpoint is called by Xendit's servers (no auth required).
     * Xendit sends an x-callback-token header for verification.
     */
    public function webhook(Request $request): JsonResponse
    {
        $callbackToken = $request->header('x-callback-token', '');

        // Verify webhook token
        if (! $this->xendit->verifyWebhookToken($callbackToken)) {
            Log::warning('Xendit webhook token verification failed');

            return response()->json(['error' => 'Invalid callback token'], 403);
        }

        // Xendit invoice callback payload is flat JSON
        $invoiceId = $request->input('id');
        $externalId = $request->input('external_id');
        $status = $request->input('status');
        $paidAmount = $request->input('paid_amount');
        $paymentMethod = $request->input('payment_method');
        $paymentChannel = $request->input('payment_channel');
        $metadata = $request->input('metadata', []);

        Log::info('Xendit webhook received', [
            'invoice_id' => $invoiceId,
            'external_id' => $externalId,
            'status' => $status,
        ]);

        if (! $invoiceId) {
            return response()->json(['error' => 'Missing invoice ID'], 400);
        }

        switch ($status) {
            case 'PAID':
            case 'SETTLED':
                $this->handleInvoicePaid($invoiceId, $externalId, $metadata, $paymentMethod, $paymentChannel);
                break;

            case 'EXPIRED':
                $this->handleInvoiceExpired($invoiceId);
                break;

            default:
                Log::info("Xendit unhandled invoice status: {$status}", ['invoice_id' => $invoiceId]);
        }

        return response()->json(['received' => true]);
    }

    /**
     * Handle PAID/SETTLED invoice webhook from Xendit.
     */
    private function handleInvoicePaid(string $invoiceId, ?string $externalId, array $metadata, ?string $paymentMethod, ?string $paymentChannel): void
    {
        // Find local payment by Xendit invoice ID (stored in checkout_session_id)
        $payment = Payment::where('checkout_session_id', $invoiceId)->first();

        if (! $payment) {
            // Try metadata org_id + create payment record
            Log::warning("Xendit webhook: no local payment for invoice {$invoiceId}");

            $orgId = $metadata['org_id'] ?? null;
            if ($orgId) {
                $payment = Payment::create([
                    'org_id' => $orgId,
                    'plan' => $metadata['plan'] ?? 'basic',
                    'amount' => ($metadata['amount_pesos'] ?? 0),
                    'currency' => 'PHP',
                    'months' => $metadata['months'] ?? 1,
                    'status' => 'pending',
                    'type' => $metadata['type'] ?? 'new',
                    'provider' => 'xendit',
                    'checkout_session_id' => $invoiceId,
                ]);
            } else {
                return;
            }
        }

        // Already processed
        if ($payment->status === 'paid') {
            Log::info("Xendit webhook: payment {$payment->id} already processed");

            return;
        }

        $method = $paymentMethod ?? $paymentChannel;
        $this->activateSubscription($payment, $invoiceId, $method);

        Log::info('Xendit webhook: subscription activated', [
            'payment_id' => $payment->id,
            'org_id' => $payment->org_id,
            'plan' => $payment->plan,
        ]);
    }

    /**
     * Handle EXPIRED invoice webhook from Xendit.
     */
    private function handleInvoiceExpired(string $invoiceId): void
    {
        $payment = Payment::where('checkout_session_id', $invoiceId)->first();
        if ($payment && $payment->isPending()) {
            $payment->markAsExpired();
            Log::info("Xendit webhook: invoice {$invoiceId} expired, payment {$payment->id} marked as expired");
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Subscription Activation
    |--------------------------------------------------------------------------
    */

    /**
     * Activate a subscription after successful payment.
     */
    private function activateSubscription(Payment $payment, ?string $paymentId = null, ?string $paymentMethod = null): void
    {
        $org = $payment->org;
        $plan = $payment->plan;
        $months = $payment->months;

        // Calculate subscription period
        $periodStart = Carbon::now();

        // If renewing and current subscription is still active, extend from paid_until
        if ($payment->type === 'renewal' && $org->paid_until && Carbon::parse($org->paid_until)->isFuture()) {
            $periodStart = Carbon::parse($org->paid_until);
        }

        $periodEnd = $periodStart->copy()->addMonths($months);

        // Update payment record
        $payment->update([
            'status' => 'paid',
            'payment_id' => $paymentId,
            'payment_method' => $paymentMethod,
            'paid_at' => now(),
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
        ]);

        // Update organization subscription
        $org->plan = $plan;
        $org->subscription_status = 'active';
        $org->trial_ends_at = null;
        $org->paid_until = $periodEnd;
        $org->save();

        // Update org_settings for the new plan
        $this->updateOrgSettingsForPlan($org, $plan);

        Log::info('Subscription activated', [
            'org_id' => $org->id,
            'plan' => $plan,
            'paid_until' => $periodEnd->toDateString(),
            'payment_id' => $payment->id,
        ]);

        // Send payment confirmation email to org admin
        try {
            $admin = $org->users()->where('role', 'admin')->first();
            if ($admin) {
                Mail::to($admin->email)->send(new PaymentConfirmationMail(
                    [
                        'name' => $org->name,
                        'admin_name' => $admin->name,
                        'dashboard_url' => config('app.frontend_url', env('FRONTEND_URL', 'http://localhost:5173')),
                    ],
                    [
                        'plan' => $plan,
                        'amount' => $payment->amount,
                        'months' => $months,
                        'payment_method' => $paymentMethod,
                        'period_end' => $periodEnd->format('M d, Y'),
                    ]
                ));
            }
        } catch (\Exception $e) {
            Log::warning('Failed to send payment confirmation email', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Update org_settings feature flags based on plan.
     */
    private function updateOrgSettingsForPlan($org, string $plan): void
    {
        $isGrowth = $plan === 'growth';

        $org->settings()->update([
            'invoice_customization_enabled' => $isGrowth,
            'editable_invoice_templates' => $isGrowth,
            'bulk_import_enabled' => $isGrowth,
            'csv_export_enabled' => $isGrowth,
            'due_date_reminders_enabled' => $isGrowth,
            'enhanced_reports_enabled' => $isGrowth,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Billing History
    |--------------------------------------------------------------------------
    */

    /**
     * Get billing/payment history for the organization.
     */
    public function billingHistory(Request $request): JsonResponse
    {
        $user = Auth::user();
        $org = $user->org;

        $payments = Payment::where('org_id', $org->id)
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get()
            ->map(function ($payment) {
                return [
                    'id' => $payment->id,
                    'plan' => $payment->plan,
                    'plan_name' => ucfirst($payment->plan),
                    'amount' => $payment->amount,
                    'formatted_amount' => $payment->formatted_amount,
                    'currency' => $payment->currency,
                    'months' => $payment->months,
                    'status' => $payment->status,
                    'status_label' => $payment->status_label,
                    'type' => $payment->type,
                    'type_label' => $payment->type_label,
                    'payment_method' => $payment->payment_method,
                    'period_start' => $payment->period_start?->toDateString(),
                    'period_end' => $payment->period_end?->toDateString(),
                    'paid_at' => $payment->paid_at?->format('M d, Y'),
                    'created_at' => $payment->created_at->format('M d, Y'),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $payments,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Cancel Subscription
    |--------------------------------------------------------------------------
    */

    /**
     * Cancel the current subscription.
     */
    public function cancel(Request $request): JsonResponse
    {
        $user = Auth::user();
        $org = $user->org;

        $previousStatus = $org->subscription_status;

        if ($previousStatus === 'cancelled') {
            return response()->json([
                'success' => false,
                'error' => 'Subscription is already cancelled.',
            ], 400);
        }

        $org->subscription_status = 'cancelled';
        $org->save();

        // Expire any pending checkout sessions
        Payment::where('org_id', $org->id)
            ->where('status', 'pending')
            ->update(['status' => 'expired']);

        Log::info('Subscription cancelled', [
            'org_id' => $org->id,
            'previous_status' => $previousStatus,
        ]);

        return response()->json([
            'success' => true,
            'message' => $previousStatus === 'active' && $org->paid_until && Carbon::parse($org->paid_until)->isFuture()
                ? 'Subscription cancelled. You can continue using GoSevia until '.Carbon::parse($org->paid_until)->format('M d, Y').'.'
                : 'Subscription cancelled.',
            'data' => [
                'previous_status' => $previousStatus,
                'subscription_status' => 'cancelled',
                'access_until' => $org->paid_until?->toDateString(),
            ],
        ]);
    }

    /**
     * Switch from pending to 14-day free trial.
     * Only allowed when subscription_status is 'pending' (registered with paid plan but never paid).
     */
    public function startTrial(Request $request): JsonResponse
    {
        $user = Auth::user();
        $org = $user->org;

        if ($org->subscription_status !== 'pending') {
            return response()->json([
                'success' => false,
                'error' => 'Free trial is only available for new accounts that haven\'t started yet.',
            ], 400);
        }

        // Expire any pending payment records
        Payment::where('org_id', $org->id)
            ->where('status', 'pending')
            ->update(['status' => 'expired']);

        // Switch to trial with growth features for 14 days
        $trialEndsAt = Carbon::now()->addDays(14);
        $org->plan = 'growth';
        $org->subscription_status = 'trial';
        $org->trial_ends_at = $trialEndsAt;
        $org->paid_until = null;
        $org->save();

        // Update org_settings to growth features
        $this->updateOrgSettingsForPlan($org, 'growth');

        Log::info('Pending user switched to trial', [
            'org_id' => $org->id,
            'trial_ends_at' => $trialEndsAt->toDateString(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Welcome! Your 14-day free trial has started with full Growth features.',
            'data' => [
                'plan' => 'growth',
                'subscription_status' => 'trial',
                'trial_ends_at' => $trialEndsAt->toDateString(),
                'days_remaining' => 14,
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | DEV-Only Endpoints (gated by environment)
    |--------------------------------------------------------------------------
    */

    /**
     * Simulate successful payment (DEV ONLY).
     */
    public function simulatePayment(Request $request): JsonResponse
    {
        if (! app()->environment('local', 'testing')) {
            return response()->json(['error' => 'Not available in production'], 403);
        }

        $request->validate([
            'plan' => 'required|string|in:basic,growth',
            'months' => 'integer|min:1|max:12',
        ]);

        $user = Auth::user();
        $org = $user->org;
        $plan = $request->input('plan');
        $months = $request->input('months', 1);
        $planPrice = Config::get("plans.plans.{$plan}.price", 0);

        $payment = Payment::create([
            'org_id' => $org->id,
            'plan' => $plan,
            'amount' => $planPrice * $months,
            'currency' => 'PHP',
            'months' => $months,
            'status' => 'paid',
            'type' => $org->subscription_status === 'active' ? 'renewal' : 'new',
            'provider' => 'simulate',
            'payment_method' => 'simulated',
            'period_start' => now(),
            'period_end' => now()->addMonths($months),
            'paid_at' => now(),
        ]);

        $org->plan = $plan;
        $org->subscription_status = 'active';
        $org->trial_ends_at = null;
        $org->paid_until = Carbon::now()->addMonths($months);
        $org->save();

        $this->updateOrgSettingsForPlan($org, $plan);

        return response()->json([
            'success' => true,
            'message' => "DEV: Payment simulated. Subscribed to {$plan} for {$months} month(s).",
            'data' => [
                'plan' => $org->plan,
                'subscription_status' => $org->subscription_status,
                'paid_until' => $org->paid_until->toDateString(),
                'payment_id' => $payment->id,
            ],
        ]);
    }

    /**
     * Simulate subscription status (DEV ONLY).
     */
    public function simulateStatus(Request $request): JsonResponse
    {
        if (! app()->environment('local', 'testing')) {
            return response()->json(['error' => 'Not available in production'], 403);
        }

        $request->validate([
            'status' => 'required|string|in:trial,active,expired,past_due,cancelled,pending',
            'days_remaining' => 'nullable|integer|min:0|max:365',
        ]);

        $user = Auth::user();
        $org = $user->org;
        $status = $request->input('status');
        $daysRemaining = $request->input('days_remaining');

        $org->subscription_status = $status;

        switch ($status) {
            case 'trial':
                $org->trial_ends_at = $daysRemaining !== null
                    ? Carbon::now()->addDays($daysRemaining)
                    : Carbon::now()->addDays(14);
                $org->paid_until = null;
                break;
            case 'active':
                $org->trial_ends_at = null;
                $org->paid_until = $daysRemaining !== null
                    ? Carbon::now()->addDays($daysRemaining)
                    : null;
                break;
            case 'expired':
            case 'cancelled':
                $org->trial_ends_at = Carbon::now()->subDays(1);
                $org->paid_until = null;
                break;
            case 'past_due':
                $org->trial_ends_at = null;
                $org->paid_until = Carbon::now()->subDays(7);
                break;
            case 'pending':
                $org->trial_ends_at = null;
                $org->paid_until = null;
                break;
        }

        $org->save();

        return response()->json([
            'success' => true,
            'message' => "DEV: Subscription status set to '{$status}'",
            'data' => [
                'subscription_status' => $org->subscription_status,
                'trial_ends_at' => $org->trial_ends_at?->toDateString(),
                'paid_until' => $org->paid_until?->toDateString(),
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    private function getUrgencyLevel(?int $daysRemaining): string
    {
        if ($daysRemaining === null) {
            return 'none';
        }
        if ($daysRemaining <= 0) {
            return 'critical';
        }
        if ($daysRemaining <= 3) {
            return 'high';
        }
        if ($daysRemaining <= 7) {
            return 'medium';
        }

        return 'low';
    }
}
