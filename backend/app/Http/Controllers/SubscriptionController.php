<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\JsonResponse;
use Carbon\Carbon;

/**
 * SubscriptionController
 * 
 * Handles subscription status, trial management, and future payment integration.
 */
class SubscriptionController extends Controller
{
    /**
     * Get current subscription status.
     * 
     * Returns detailed subscription info including trial countdown,
     * plan details, and any restrictions in effect.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function status(Request $request): JsonResponse
    {
        $user = Auth::user();
        $org = $user->org;

        if (!$org) {
            return response()->json([
                'success' => false,
                'error' => 'No organization found',
            ], 404);
        }

        $status = $org->subscription_status ?? 'trial';
        $trialEndsAt = $org->trial_ends_at ? Carbon::parse($org->trial_ends_at) : null;
        $paidUntil = $org->paid_until ? Carbon::parse($org->paid_until) : null;
        $now = Carbon::now();

        // Calculate days remaining
        $daysRemaining = null;
        $isExpired = false;
        $effectiveStatus = $status;

        switch ($status) {
            case 'trial':
                if ($trialEndsAt) {
                    $daysRemaining = max(0, $now->diffInDays($trialEndsAt, false));
                    if ($daysRemaining <= 0) {
                        $effectiveStatus = 'expired';
                        $isExpired = true;
                        $daysRemaining = 0;
                    }
                } else {
                    $daysRemaining = 14; // Default if not set
                }
                break;

            case 'active':
                if ($paidUntil) {
                    $daysRemaining = max(0, $now->diffInDays($paidUntil, false));
                } else {
                    $daysRemaining = null; // Indefinitely active (grandfathered)
                }
                break;

            case 'expired':
            case 'cancelled':
                $isExpired = true;
                $daysRemaining = 0;
                break;

            case 'past_due':
                $daysRemaining = 0;
                break;
        }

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
                'can_use_app' => !$isExpired,
                'show_trial_banner' => $status === 'trial' && !$isExpired,
                'show_expired_overlay' => $isExpired,
                'urgency' => $this->getUrgencyLevel($daysRemaining),
            ],
        ]);
    }

    /**
     * Initiate checkout process (placeholder for payment integration).
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function checkout(Request $request): JsonResponse
    {
        $request->validate([
            'plan' => 'required|string|in:basic,growth',
        ]);

        $user = Auth::user();
        $org = $user->org;
        $plan = $request->input('plan');

        // TODO: Integrate with payment provider (PayMongo, Stripe, etc.)
        // For now, return instructions for manual payment

        return response()->json([
            'success' => true,
            'message' => 'Payment integration coming soon',
            'data' => [
                'plan' => $plan,
                'instructions' => 'Please contact support to set up your subscription.',
                'support_email' => 'support@gosevia.com',
                // When payment is ready:
                // 'checkout_url' => 'https://checkout.paymongo.com/...',
                // 'session_id' => '...',
            ],
        ]);
    }

    /**
     * Handle payment webhook (placeholder for payment provider callbacks).
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function webhook(Request $request): JsonResponse
    {
        // TODO: Validate webhook signature
        // TODO: Process payment events (payment.successful, subscription.cancelled, etc.)
        
        return response()->json(['received' => true]);
    }

    /**
     * Simulate successful payment (DEV ONLY - remove before production).
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function simulatePayment(Request $request): JsonResponse
    {
        $request->validate([
            'plan' => 'required|string|in:basic,growth',
            'months' => 'integer|min:1|max:12',
        ]);

        $user = Auth::user();
        $org = $user->org;
        $plan = $request->input('plan');
        $months = $request->input('months', 1);

        $org->plan = $plan;
        $org->subscription_status = 'active';
        $org->trial_ends_at = null;
        $org->paid_until = Carbon::now()->addMonths($months);
        $org->save();

        return response()->json([
            'success' => true,
            'message' => "Payment simulated successfully. Subscribed to {$plan} plan for {$months} month(s).",
            'data' => [
                'plan' => $org->plan,
                'subscription_status' => $org->subscription_status,
                'paid_until' => $org->paid_until->toDateString(),
            ],
        ]);
    }

    /**
     * Simulate subscription status for testing (DEV ONLY).
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function simulateStatus(Request $request): JsonResponse
    {
        $request->validate([
            'status' => 'required|string|in:trial,active,expired,past_due,cancelled',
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
        }

        $org->save();

        return response()->json([
            'success' => true,
            'message' => "Subscription status set to '{$status}'",
            'data' => [
                'subscription_status' => $org->subscription_status,
                'trial_ends_at' => $org->trial_ends_at?->toDateString(),
                'paid_until' => $org->paid_until?->toDateString(),
            ],
        ]);
    }

    /**
     * Cancel subscription.
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function cancel(Request $request): JsonResponse
    {
        $user = Auth::user();
        $org = $user->org;

        // For trial users, just mark as cancelled
        // For paying users, would cancel with payment provider

        $previousStatus = $org->subscription_status;
        $org->subscription_status = 'cancelled';
        $org->save();

        return response()->json([
            'success' => true,
            'message' => 'Subscription cancelled',
            'data' => [
                'previous_status' => $previousStatus,
                'subscription_status' => 'cancelled',
            ],
        ]);
    }

    /**
     * Determine urgency level based on days remaining.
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
