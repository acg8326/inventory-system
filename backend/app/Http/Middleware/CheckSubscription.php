<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

/**
 * CheckSubscription Middleware
 * 
 * Validates subscription status and enforces restrictions for expired trials.
 * - Calculates trial days remaining
 * - Blocks restricted actions when subscription is expired
 * - Adds subscription info to response headers
 */
class CheckSubscription
{
    /**
     * Routes that are always allowed regardless of subscription status.
     * These allow users to view their account and subscribe.
     */
    protected array $alwaysAllowed = [
        'api/user',
        'api/auth/logout',
        'api/settings',
        'api/subscription',
        'api/plans',
        'api/orgs', // Allow viewing org info
    ];

    /**
     * Routes that are blocked when subscription is expired.
     * Read-only operations on these routes are still allowed via GET.
     */
    protected array $restrictedWhenExpired = [
        'api/invoices',
        'api/inventory',
        'api/clients',
        'api/reports',
    ];

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        
        if (!$user || !$user->org) {
            return $next($request);
        }

        $org = $user->org;
        $subscriptionStatus = $org->subscription_status ?? 'trial';
        $trialEndsAt = $org->trial_ends_at ? Carbon::parse($org->trial_ends_at) : null;
        $paidUntil = $org->paid_until ? Carbon::parse($org->paid_until) : null;
        
        // Calculate subscription info
        $subscriptionInfo = $this->calculateSubscriptionInfo($subscriptionStatus, $trialEndsAt, $paidUntil);
        
        // Store subscription info in request for controllers to use
        $request->attributes->set('subscription_status', $subscriptionInfo['status']);
        $request->attributes->set('subscription_days_remaining', $subscriptionInfo['days_remaining']);
        $request->attributes->set('subscription_is_expired', $subscriptionInfo['is_expired']);
        
        // Check if action should be blocked
        if ($subscriptionInfo['is_expired']) {
            $path = $request->path();
            $method = $request->method();
            
            // Always allow certain routes
            foreach ($this->alwaysAllowed as $allowed) {
                if (str_starts_with($path, $allowed)) {
                    return $this->addSubscriptionHeaders($next($request), $subscriptionInfo);
                }
            }
            
            // For restricted routes, block write operations (POST, PUT, PATCH, DELETE)
            foreach ($this->restrictedWhenExpired as $restricted) {
                if (str_starts_with($path, $restricted)) {
                    if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'])) {
                        return response()->json([
                            'success' => false,
                            'error' => 'subscription_expired',
                            'message' => 'Your trial has expired. Please subscribe to continue using this feature.',
                            'subscription' => $subscriptionInfo,
                        ], 403);
                    }
                }
            }
        }
        
        return $this->addSubscriptionHeaders($next($request), $subscriptionInfo);
    }

    /**
     * Calculate subscription status and days remaining.
     */
    protected function calculateSubscriptionInfo(string $status, ?Carbon $trialEndsAt, ?Carbon $paidUntil): array
    {
        $now = Carbon::now();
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
                    // No trial end date set, assume 14 days from now (shouldn't happen)
                    $daysRemaining = 14;
                }
                break;

            case 'active':
                if ($paidUntil) {
                    $daysRemaining = max(0, $now->diffInDays($paidUntil, false));
                    if ($daysRemaining <= 0) {
                        $effectiveStatus = 'past_due';
                        // Grace period: don't immediately expire active subscriptions
                        $daysRemaining = 0;
                    }
                } else {
                    // No paid_until date, treat as indefinitely active (grandfathered)
                    $daysRemaining = null;
                }
                break;

            case 'pending':
                // Pending = registered with paid plan but hasn't paid yet — block access
                $isExpired = true;
                $daysRemaining = 0;
                break;

            case 'expired':
                $isExpired = true;
                $daysRemaining = 0;
                break;

            case 'cancelled':
                // Cancelled but paid_until still in the future — allow access until then
                if ($paidUntil && $paidUntil->isFuture()) {
                    $daysRemaining = max(0, $now->diffInDays($paidUntil, false));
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
                    $isExpired = true;
                    $daysRemaining = 0;
                }
                break;
        }

        return [
            'status' => $effectiveStatus,
            'days_remaining' => $daysRemaining,
            'is_expired' => $isExpired,
            'trial_ends_at' => $trialEndsAt?->toDateString(),
            'paid_until' => $paidUntil?->toDateString(),
        ];
    }

    /**
     * Add subscription info to response headers.
     */
    protected function addSubscriptionHeaders($response, array $subscriptionInfo)
    {
        if (method_exists($response, 'header')) {
            $response->header('X-Subscription-Status', $subscriptionInfo['status']);
            if ($subscriptionInfo['days_remaining'] !== null) {
                $response->header('X-Subscription-Days-Remaining', $subscriptionInfo['days_remaining']);
            }
        }
        
        return $response;
    }
}
