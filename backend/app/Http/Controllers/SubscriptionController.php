<?php

namespace App\Http\Controllers;

use App\Mail\PaymentConfirmationMail;
use App\Mail\SubscriptionInvoiceMail;
use App\Models\Payment;
use App\Services\HitPayService;
use App\Services\PaymentAuditService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * SubscriptionController
 *
 * Handles subscription lifecycle:
 * - Status checks and trial management
 * - Invoice creation (HitPay)
 * - Webhook handling for payment confirmation
 * - Billing history
 * - Plan upgrades and renewals
 * - Cancellation
 */
class SubscriptionController extends Controller
{
    public function __construct(
        private HitPayService $hitpay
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
                'payment_configured' => $this->hitpay->isConfigured(),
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
    | Upgrade Preview (Proration Calculation)
    |--------------------------------------------------------------------------
    */

    /**
     * Calculate prorated upgrade pricing.
     * Per Return & Refund Policy §6: "Upgrades take effect immediately.
     * You will be charged the prorated difference for the remainder of the billing cycle."
     */
    public function upgradePreview(Request $request): JsonResponse
    {
        $request->validate([
            'plan' => 'required|string|in:basic,growth',
        ]);

        $user = Auth::user();
        $org = $user->org;
        $targetPlan = $request->input('plan');

        if (! $org) {
            return response()->json(['success' => false, 'error' => 'No organization found'], 404);
        }

        $proration = $this->calculateProration($org, $targetPlan);

        if (! $proration['eligible']) {
            return response()->json([
                'success' => false,
                'error' => $proration['reason'],
            ], 400);
        }

        return response()->json([
            'success' => true,
            'data' => $proration,
        ]);
    }

    /**
     * Calculate proration details for a plan upgrade.
     *
     * Returns the prorated amount the user needs to pay for upgrading
     * mid-cycle, crediting unused time on the current plan.
     */
    private function calculateProration($org, string $targetPlan): array
    {
        $currentPlan = $org->plan;
        $paidUntil = $org->paid_until ? Carbon::parse($org->paid_until) : null;
        $now = Carbon::now();

        // Must be actively subscribed with a paid_until date to prorate
        if (! in_array($org->subscription_status, ['active', 'past_due']) || ! $paidUntil) {
            return [
                'eligible' => false,
                'reason' => 'Proration only applies to active paid subscriptions.',
            ];
        }

        // Must be an actual upgrade
        $currentLevel = config("plans.hierarchy.{$currentPlan}", 0);
        $targetLevel = config("plans.hierarchy.{$targetPlan}", 0);
        if ($targetLevel <= $currentLevel) {
            return [
                'eligible' => false,
                'reason' => 'Target plan must be higher than current plan.',
            ];
        }

        // Find the last paid payment to determine the billing cycle
        $lastPayment = Payment::where('org_id', $org->id)
            ->where('status', 'paid')
            ->latest('paid_at')
            ->first();

        $periodStart = $lastPayment?->period_start
            ? Carbon::parse($lastPayment->period_start)
            : $paidUntil->copy()->subMonth();
        $periodEnd = $paidUntil;

        $totalDays = max(1, (int) $periodStart->diffInDays($periodEnd));
        $remainingDays = max(0, (int) $now->startOfDay()->diffInDays($periodEnd->startOfDay(), false));

        // Don't prorate if less than 1 day remaining
        if ($remainingDays <= 0) {
            return [
                'eligible' => false,
                'reason' => 'Current billing cycle has ended. Please renew with the new plan.',
            ];
        }

        $currentPrice = (float) Config::get("plans.plans.{$currentPlan}.price", 0);
        $targetPrice = (float) Config::get("plans.plans.{$targetPlan}.price", 0);

        // Calculate based on last payment's months to handle multi-month cycles
        $months = $lastPayment?->months ?? 1;
        $currentTotal = $currentPrice * $months;
        $targetTotal = $targetPrice * $months;

        // Apply same discounts as frontend for multi-month
        if ($months >= 12) {
            $currentTotal = round($currentTotal * 0.9);
            $targetTotal = round($targetTotal * 0.9);
        } elseif ($months >= 6) {
            $currentTotal = round($currentTotal * 0.95);
            $targetTotal = round($targetTotal * 0.95);
        }

        // Prorated credit: unused portion of current plan
        $dailyCurrentRate = $currentTotal / $totalDays;
        $upgradeCredit = round($dailyCurrentRate * $remainingDays, 2);

        // Prorated cost: remaining portion at new plan rate
        $dailyTargetRate = $targetTotal / $totalDays;
        $upgradeCost = round($dailyTargetRate * $remainingDays, 2);

        // Amount due = new plan cost for remaining days - credit from current plan
        $subtotal = max(0, round($upgradeCost - $upgradeCredit, 2));

        $vatRate = 12.00;
        $vatAmount = round($subtotal * ($vatRate / 100), 2);
        $totalAmount = round($subtotal + $vatAmount, 2);

        return [
            'eligible' => true,
            'current_plan' => $currentPlan,
            'target_plan' => $targetPlan,
            'period_start' => $periodStart->toDateString(),
            'period_end' => $periodEnd->toDateString(),
            'total_days' => $totalDays,
            'remaining_days' => $remainingDays,
            'current_plan_credit' => $upgradeCredit,
            'new_plan_cost' => $upgradeCost,
            'subtotal' => $subtotal,
            'vat_rate' => $vatRate,
            'vat_amount' => $vatAmount,
            'total' => $totalAmount,
            'current_plan_price' => $currentPrice,
            'target_plan_price' => $targetPrice,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Checkout (Create Payment Session)
    |--------------------------------------------------------------------------
    */

    /**
     * Create a HitPay Invoice for subscription payment.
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

        // If there's a very recent pending checkout for the same plan+months, reuse it
        $recentPending = Payment::where('org_id', $org->id)
            ->where('plan', $plan)
            ->where('months', $months)
            ->where('status', 'pending')
            ->where('created_at', '>=', now()->subMinutes(5))
            ->first();

        if ($recentPending && $recentPending->checkout_session_id && $this->hitpay->isConfigured()) {
            $existingInvoice = $this->hitpay->getInvoice($recentPending->checkout_session_id);
            $existingStatus = strtolower((string) ($existingInvoice['status'] ?? ''));

            if ($existingInvoice && in_array($existingStatus, ['pending', 'unpaid'])) {
                PaymentAuditService::logApiCall($recentPending, $request, 200, 'checkout_created');

                return response()->json([
                    'success' => true,
                    'data' => [
                        'checkout_url' => $existingInvoice['url'] ?? $existingInvoice['invoice_url'] ?? null,
                        'invoice_id' => $recentPending->checkout_session_id,
                        'payment_id' => $recentPending->id,
                        'plan' => $plan,
                        'amount' => $recentPending->formatted_amount,
                        'months' => $months,
                        'mode' => 'hitpay',
                        'reused' => true,
                    ],
                ]);
            }
        }

        // Check if HitPay is configured
        if (! $this->hitpay->isConfigured()) {
            // Fallback: Create payment record in pending state and return instructions
            $planPrice = Config::get("plans.plans.{$plan}.price", 0);
            $upgradeCredit = 0;

            // Apply proration for upgrades (per Return & Refund Policy §6)
            if ($type === 'upgrade') {
                $proration = $this->calculateProration($org, $plan);
                if ($proration['eligible']) {
                    $subtotal = $proration['subtotal'];
                    $vatRate = $proration['vat_rate'];
                    $vatAmount = $proration['vat_amount'];
                    $totalAmount = $proration['total'];
                    $upgradeCredit = $proration['current_plan_credit'];
                    $months = 0; // Prorated upgrade covers remaining cycle, not full months
                } else {
                    return response()->json(['success' => false, 'error' => $proration['reason']], 400);
                }
            } else {
                $subtotal = $planPrice * $months;
                $vatRate = 12.00;
                $vatAmount = round($subtotal * ($vatRate / 100), 2);
                $totalAmount = round($subtotal + $vatAmount, 2);
            }

            $payment = Payment::create([
                'org_id' => $org->id,
                'plan' => $plan,
                'subtotal' => $subtotal,
                'vat_rate' => $vatRate,
                'vat_amount' => $vatAmount,
                'upgrade_credit' => $upgradeCredit,
                'amount' => $totalAmount,
                'currency' => 'PHP',
                'months' => $months,
                'status' => 'pending',
                'type' => $type,
                'provider' => 'manual',
            ]);

            PaymentAuditService::log($payment, 'checkout_created', [
                'actor' => 'system',
                'http_method' => $request->method(),
                'http_status' => 200,
                'client_ip' => $request->ip(),
                'payment_method_requested' => 'manual',
                'notes' => 'Manual fallback checkout created (gateway not configured).',
            ]);

            return response()->json([
                'success' => true,
                'data' => [
                    'payment_id' => $payment->id,
                    'plan' => $plan,
                    'amount' => $payment->formatted_amount,
                    'mode' => 'manual',
                    'instructions' => 'HitPay is not yet configured. Please contact support to complete your payment.',
                    'support_email' => 'support@gosevia.com',
                ],
            ]);
        }

        // Create HitPay invoice (with proration for upgrades)
        $upgradeCredit = 0;
        $prorationMeta = [];
        if ($type === 'upgrade') {
            $proration = $this->calculateProration($org, $plan);
            if (! $proration['eligible']) {
                return response()->json(['success' => false, 'error' => $proration['reason']], 400);
            }
            $upgradeCredit = $proration['current_plan_credit'];
            $prorationMeta = [
                'upgrade_credit' => $upgradeCredit,
                'remaining_days' => $proration['remaining_days'],
                'current_plan' => $proration['current_plan'],
            ];
        }

        $result = $this->hitpay->createInvoice($org, $plan, $months, $type, $prorationMeta, $type === 'upgrade' ? $proration : null);

        if (! $result['success']) {
            return response()->json([
                'success' => false,
                'error' => 'Failed to create payment session',
                'message' => $result['error'] ?? 'Please try again or contact support.',
            ], 500);
        }

        // Create local payment record linked to HitPay invoice
        $planPrice = Config::get("plans.plans.{$plan}.price", 0);
        if ($type === 'upgrade' && isset($proration)) {
            $subtotal = $proration['subtotal'];
            $vatRate = $proration['vat_rate'];
            $vatAmount = $proration['vat_amount'];
            $totalAmount = $proration['total'];
            $months = 0; // Prorated upgrade covers remaining cycle
        } else {
            $subtotal = $planPrice * $months;
            $vatRate = $result['vat_rate'] ?? 12.00;
            $vatAmount = $result['vat_amount'] ?? round($subtotal * ($vatRate / 100), 2);
            $totalAmount = $result['amount'] ?? round($subtotal + $vatAmount, 2);
        }

        $payment = Payment::create([
            'org_id' => $org->id,
            'plan' => $plan,
            'subtotal' => $subtotal,
            'vat_rate' => $vatRate,
            'vat_amount' => $vatAmount,
            'upgrade_credit' => $upgradeCredit,
            'amount' => $totalAmount,
            'currency' => 'PHP',
            'months' => $months,
            'status' => 'pending',
            'type' => $type,
            'provider' => 'hitpay',
            'checkout_session_id' => $result['invoice_id'],
        ]);

        PaymentAuditService::log($payment, 'checkout_created', [
            'actor' => 'system',
            'http_method' => $request->method(),
            'http_status' => 200,
            'client_ip' => $request->ip(),
            'hitpay_payment_id' => $result['invoice_id'] ?? null,
            'payment_method_requested' => implode(',', (array) config('hitpay.payment_methods', [])),
            'amount_expected' => (float) $payment->amount,
            'notes' => 'Hosted checkout created via HitPay.',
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
                'mode' => 'hitpay',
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
     * Called by frontend after returning from HitPay invoice page.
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
            PaymentAuditService::logApiCall($payment, $request, 200, 'verification_checked');

            return response()->json([
                'success' => true,
                'data' => [
                    'status' => 'paid',
                    'plan' => $payment->plan,
                    'already_processed' => true,
                ],
            ]);
        }

        // Check with HitPay
        if ($this->hitpay->isConfigured()) {
            $invoice = $this->hitpay->getInvoice($invoiceId);

            if ($invoice) {
                $invoiceStatus = strtolower((string) ($invoice['status'] ?? 'pending'));

                if (in_array($invoiceStatus, ['completed', 'succeeded', 'paid'])) {
                    // Validate paid amount matches expected plan price
                    $paidAmount = (float) ($invoice['amount'] ?? 0);
                    $expectedAmount = (float) $payment->amount;

                    if ($expectedAmount > 0 && abs($paidAmount - $expectedAmount) > 1.00) {
                        Log::warning('HitPay verify-payment: amount mismatch', [
                            'payment_id' => $payment->id,
                            'expected' => $expectedAmount,
                            'paid' => $paidAmount,
                        ]);

                        PaymentAuditService::logAmountMismatch($payment, $expectedAmount, $paidAmount, [
                            'event_type' => 'verification_checked',
                            'http_method' => $request->method(),
                            'http_status' => 422,
                            'client_ip' => $request->ip(),
                        ]);

                        return response()->json([
                            'success' => false,
                            'error' => 'Payment amount mismatch. Please contact support.',
                        ], 422);
                    }

                    // Payment was made — process with DB lock to prevent race condition
                    $hitpayPaymentId = $invoice['id'] ?? null;
                    $paymentMethod = $this->extractPaymentMethod($invoice);

                    $this->safeActivateSubscription($payment, $hitpayPaymentId, $paymentMethod);

                    PaymentAuditService::log($payment, 'verification_checked', [
                        'actor' => 'user_verify',
                        'http_method' => $request->method(),
                        'http_status' => 200,
                        'client_ip' => $request->ip(),
                        'hitpay_payment_id' => $hitpayPaymentId,
                        'payment_method_received' => $paymentMethod,
                        'amount_received' => $paidAmount,
                        'amount_expected' => $expectedAmount,
                    ]);

                    return response()->json([
                        'success' => true,
                        'data' => [
                            'status' => 'paid',
                            'plan' => $payment->plan,
                            'paid_until' => $payment->org->fresh()->paid_until?->toDateString(),
                        ],
                    ]);
                }

                if ($invoiceStatus === 'expired') {
                    $payment->markAsExpired();

                    PaymentAuditService::log($payment, 'payment_expired', [
                        'actor' => 'user_verify',
                        'http_method' => $request->method(),
                        'http_status' => 200,
                        'client_ip' => $request->ip(),
                        'notes' => 'Payment marked expired from verify-payment flow.',
                    ]);

                    return response()->json([
                        'success' => true,
                        'data' => ['status' => 'expired'],
                    ]);
                }

                if (in_array($invoiceStatus, ['failed', 'canceled', 'cancelled'])) {
                    $payment->markAsFailed();

                    PaymentAuditService::log($payment, 'payment_failed', [
                        'actor' => 'user_verify',
                        'http_method' => $request->method(),
                        'http_status' => 200,
                        'client_ip' => $request->ip(),
                        'error_code' => 'VERIFY_PAYMENT_FAILED',
                        'error_message' => "HitPay invoice status was {$invoiceStatus}",
                    ]);

                    return response()->json([
                        'success' => true,
                        'data' => ['status' => 'failed'],
                    ]);
                }
            }
        }

        PaymentAuditService::log($payment, 'verification_checked', [
            'actor' => 'user_verify',
            'http_method' => $request->method(),
            'http_status' => 200,
            'client_ip' => $request->ip(),
            'notes' => 'Verify-payment called, payment still pending.',
        ]);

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
    | Webhook (HitPay server-to-server callback)
    |--------------------------------------------------------------------------
    */

    /**
     * Handle HitPay webhook callback.
     * This endpoint is called by HitPay servers (no auth required).
     */
    public function webhook(Request $request): JsonResponse
    {
        $rawPayload = $request->getContent();
        $signature = $request->header('Hitpay-Signature', '');
        $hitpayRequestId = $request->header('X-Request-Id') ?? $request->header('Hitpay-Request-Id');

        if (! $signature || ! $this->hitpay->verifyWebhookToken($signature, $rawPayload)) {
            Log::warning('HitPay webhook signature verification failed', [
                'ip' => $request->ip(),
                'has_signature' => (bool) $signature,
                'request_id' => $hitpayRequestId,
            ]);

            // Log signature failure for audit trail
            PaymentAuditService::logSignatureVerification(
                null,
                $request,
                false,
                $signature,
                '',
                []
            );

            return response()->json(['error' => 'Invalid signature'], 403);
        }

        $payload = $request->json()->all();
        $eventName = $payload['type'] ?? $payload['event'] ?? null;

        if (! $eventName) {
            $eventObject = strtolower((string) $request->header('Hitpay-Event-Object', ''));
            $eventType = strtolower((string) $request->header('Hitpay-Event-Type', ''));
            $eventName = $eventObject && $eventType ? "{$eventObject}.{$eventType}" : null;
        }

        $paymentData = is_array($payload['data'] ?? null) ? $payload['data'] : $payload;
        $paymentRequestId = $paymentData['id'] ?? $paymentData['payment_request_id'] ?? null;
        $status = strtolower((string) ($paymentData['status'] ?? ''));

        Log::info('HitPay Webhook Full Payload', [
            'body' => $payload,
            'ip' => $request->ip(),
            'event' => $eventName,
        ]);

        Log::info('HitPay webhook received', [
            'payment_request_id' => $paymentRequestId,
            'status' => $status,
            'event' => $eventName,
        ]);

        if (! $paymentRequestId) {
            Log::warning('HitPay webhook: missing payment request ID');
            return response()->json(['error' => 'Missing payment request ID'], 400);
        }

        // Find the payment record associated with this HitPay invoice
        $payment = Payment::where('checkout_session_id', $paymentRequestId)->first();

        // Log webhook received with full context
        PaymentAuditService::logWebhook(
            $payment,
            $request,
            'webhook_received',
            $paymentData,
            ['hitpay_request_id' => $hitpayRequestId]
        );

        if (in_array($eventName, ['payment_request.completed', 'charge.created']) || in_array($status, ['completed', 'succeeded', 'paid'])) {
            $this->handlePaymentCompleted($paymentRequestId, $payload);
        } elseif (in_array($eventName, ['payment_request.failed']) || in_array($status, ['failed', 'error', 'canceled', 'cancelled'])) {
            $this->handlePaymentFailed($paymentRequestId, $payload);
        } elseif ($status === 'expired') {
            $this->handleInvoiceExpired($paymentRequestId);
        } else {
            Log::info('HitPay webhook unhandled event', [
                'event' => $eventName,
                'status' => $status,
                'payment_request_id' => $paymentRequestId,
            ]);

            if ($payment) {
                PaymentAuditService::log($payment, 'webhook_processed', [
                    'http_status' => 200,
                    'notes' => "Unhandled event type: {$eventName} with status: {$status}",
                ]);
            }
        }

        return response()->json(['received' => true]);
    }

    /**
     * Handle completed payment request webhook from HitPay.
     */
    private function handlePaymentCompleted(string $invoiceId, array $payload): void
    {
        $payment = Payment::where('checkout_session_id', $invoiceId)->first();

        if (! $payment) {
            Log::warning("HitPay webhook: payment not found for {$invoiceId}");
            return;
        }

        if (! $payment->isPending()) {
            // Log duplicate/already-processed webhook
            PaymentAuditService::log($payment, 'webhook_processed', [
                'notes' => 'Payment already processed, skipping reactivation',
                'http_status' => 200,
            ]);
            Log::info('HitPay webhook: payment already processed, skipping', [
                'payment_id' => $payment->id,
                'status' => $payment->status,
            ]);
            return;
        }

        $paymentData = is_array($payload['data'] ?? null) ? $payload['data'] : $payload;
        $reportedAmount = (float) ($paymentData['amount'] ?? 0);
        $expectedAmount = (float) $payment->amount;

        if ($expectedAmount > 0 && $reportedAmount > 0 && abs($reportedAmount - $expectedAmount) > 1.00) {
            Log::warning('HitPay webhook: amount mismatch — activation blocked', [
                'payment_id' => $payment->id,
                'expected' => $expectedAmount,
                'paid' => $reportedAmount,
                'invoice_id' => $invoiceId,
            ]);

            // Log amount mismatch for investigation
            PaymentAuditService::logAmountMismatch($payment, $expectedAmount, $reportedAmount, [
                'event_type' => 'webhook_processed',
                'notes' => 'Payment rejected due to amount mismatch',
            ]);
            return;
        }

        $method = $this->extractPaymentMethod($paymentData);
        $this->safeActivateSubscription($payment, $paymentData['id'] ?? $invoiceId, $method);

        Log::info('HitPay webhook: subscription activated', [
            'payment_id' => $payment->id,
            'org_id' => $payment->org_id,
            'plan' => $payment->plan,
        ]);

        // Log successful activation
        PaymentAuditService::log($payment, 'payment_activated', [
            'http_status' => 200,
            'payment_method_received' => $method,
            'amount_received' => $reportedAmount,
        ]);
    }

    /**
     * Handle EXPIRED invoice webhook from HitPay.
     */
    private function handleInvoiceExpired(string $invoiceId): void
    {
        $payment = Payment::where('checkout_session_id', $invoiceId)->first();
        if ($payment && $payment->isPending()) {
            $payment->markAsExpired();

            PaymentAuditService::log($payment, 'payment_expired', [
                'http_status' => 200,
            ]);

            Log::info("HitPay webhook: invoice {$invoiceId} expired, payment {$payment->id} marked as expired");
        }
    }

    /**
     * Handle FAILED invoice webhook from HitPay.
     */
    private function handlePaymentFailed(string $invoiceId, array $payload): void
    {
        $payment = Payment::where('checkout_session_id', $invoiceId)->first();
        if ($payment && $payment->isPending()) {
            $payment->update(['status' => 'failed']);

            PaymentAuditService::log($payment, 'payment_failed', [
                'http_status' => 200,
                'error_code' => 'PAYMENT_FAILED',
                'error_message' => 'Payment failed at HitPay',
            ]);

            Log::info('HitPay webhook: payment failed', [
                'invoice_id' => $invoiceId,
                'payment_id' => $payment->id,
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Subscription Activation
    |--------------------------------------------------------------------------
    */

    /**
     * Safely activate a subscription with DB transaction + row lock.
     * Prevents race conditions between webhook and verifyPayment running concurrently.
     */
    private function safeActivateSubscription(Payment $payment, ?string $paymentId = null, ?string $paymentMethod = null): void
    {
        DB::transaction(function () use ($payment, $paymentId, $paymentMethod) {
            // Re-fetch with row lock to prevent concurrent activation
            $lockedPayment = Payment::where('id', $payment->id)->lockForUpdate()->first();

            if (! $lockedPayment || ! $lockedPayment->isPending()) {
                Log::info("Activation skipped: payment {$payment->id} is not pending (lock check)");
                return;
            }

            $this->activateSubscription($lockedPayment, $paymentId, $paymentMethod);
        });
    }

    /**
     * Activate a subscription after successful payment.
     * IMPORTANT: Always call via safeActivateSubscription() to ensure DB locking.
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

        // For upgrades: keep the current billing cycle end date (prorated payment covers remaining days)
        if ($payment->type === 'upgrade' && $org->paid_until && Carbon::parse($org->paid_until)->isFuture()) {
            $periodEnd = Carbon::parse($org->paid_until);
        } else {
            $periodEnd = $periodStart->copy()->addMonths($months);
        }

        // Generate subscription invoice number
        $invoiceNumber = $payment->invoice_number ?? Payment::generateInvoiceNumber();

        // Ensure VAT fields are populated (for webhook-created payments)
        if (empty($payment->subtotal) || $payment->subtotal == 0) {
            $planPrice = Config::get("plans.plans.{$plan}.price", 0);
            $subtotal = $planPrice * $months;
            $vatRate = 12.00;
            $vatAmount = round($subtotal * ($vatRate / 100), 2);
            $totalAmount = round($subtotal + $vatAmount, 2);
        } else {
            $subtotal = $payment->subtotal;
            $vatRate = $payment->vat_rate;
            $vatAmount = $payment->vat_amount;
            $totalAmount = $payment->amount;
        }

        // Update payment record
        $payment->update([
            'invoice_number' => $invoiceNumber,
            'subtotal' => $subtotal,
            'vat_rate' => $vatRate,
            'vat_amount' => $vatAmount,
            'amount' => $totalAmount,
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
            'invoice_number' => $invoiceNumber,
            'paid_until' => $periodEnd->toDateString(),
            'payment_id' => $payment->id,
        ]);

        // Send emails to org admin
        try {
            $admin = $org->users()->where('role', 'admin')->first();
            if ($admin) {
                $dashboardUrl = config('app.frontend_url', 'http://localhost:5173');

                // 1. Quick payment confirmation email
                Mail::to($admin->email)->send(new PaymentConfirmationMail(
                    [
                        'name' => $org->name,
                        'admin_name' => $admin->name,
                        'dashboard_url' => $dashboardUrl,
                    ],
                    [
                        'plan' => $plan,
                        'amount' => $totalAmount,
                        'months' => $months,
                        'payment_method' => $paymentMethod,
                        'period_end' => $periodEnd->format('M d, Y'),
                    ]
                ));

                // 2. Detailed subscription invoice email
                Mail::to($admin->email)->send(new SubscriptionInvoiceMail(
                    [
                        'name' => $org->name,
                        'admin_name' => $admin->name,
                        'admin_email' => $admin->email,
                        'dashboard_url' => $dashboardUrl,
                    ],
                    [
                        'invoice_number' => $invoiceNumber,
                        'plan' => $plan,
                        'plan_name' => ucfirst($plan),
                        'months' => $months,
                        'unit_price' => Config::get("plans.plans.{$plan}.price", 0),
                        'subtotal' => $subtotal,
                        'vat_rate' => $vatRate,
                        'vat_amount' => $vatAmount,
                        'total' => $totalAmount,
                        'payment_method' => $paymentMethod,
                        'payment_id' => $paymentId,
                        'hitpay_reference' => $payment->checkout_session_id,
                        'invoice_date' => now()->format('F j, Y'),
                        'period_start' => $periodStart->format('M d, Y'),
                        'period_end' => $periodEnd->format('M d, Y'),
                        'type' => $payment->type,
                    ]
                ));
            }
        } catch (\Exception $e) {
            Log::warning('Failed to send payment emails', ['error' => $e->getMessage()]);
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
                    'invoice_number' => $payment->invoice_number,
                    'plan' => $payment->plan,
                    'plan_name' => ucfirst($payment->plan),
                    'subtotal' => $payment->subtotal,
                    'vat_rate' => $payment->vat_rate,
                    'vat_amount' => $payment->vat_amount,
                    'upgrade_credit' => $payment->upgrade_credit,
                    'amount' => $payment->amount,
                    'formatted_subtotal' => $payment->formatted_subtotal,
                    'formatted_vat' => $payment->formatted_vat_amount,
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

        // Expire any pending checkout sessions (locally + on HitPay)
        $pendingPayments = Payment::where('org_id', $org->id)
            ->where('status', 'pending')
            ->get();

        foreach ($pendingPayments as $pendingPayment) {
            // Expire the HitPay invoice remotely to prevent late payment reactivating subscription
            if ($pendingPayment->checkout_session_id && $this->hitpay->isConfigured()) {
                $this->hitpay->expireInvoice($pendingPayment->checkout_session_id);
            }
            $pendingPayment->update(['status' => 'expired']);
        }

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

        // Prevent trial reuse — check if org has ever had a trial
        if ($org->trial_used_at) {
            return response()->json([
                'success' => false,
                'error' => 'Free trial has already been used for this organization.',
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
        $org->trial_used_at = Carbon::now();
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

    private function extractPaymentMethod(array $payload): ?string
    {
        if (! empty($payload['payment_method'])) {
            return (string) $payload['payment_method'];
        }

        if (! empty($payload['payment_provider']['charge']['method'])) {
            return (string) $payload['payment_provider']['charge']['method'];
        }

        if (! empty($payload['payment_provider']['code'])) {
            return (string) $payload['payment_provider']['code'];
        }

        return null;
    }
}
