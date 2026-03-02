<?php

namespace App\Http\Controllers;

use App\Services\PlanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PlanController extends Controller
{
    protected $planService;

    public function __construct(PlanService $planService)
    {
        $this->planService = $planService;
    }

    /**
     * Get all available plans
     * 
     * @return \Illuminate\Http\JsonResponse
     */
    public function index()
    {
        $plans = $this->planService->getAllPlans();
        
        // Transform for API response
        $result = [];
        foreach ($plans as $slug => $plan) {
            $result[] = [
                'slug' => $slug,
                'name' => $plan['name'],
                'price' => $plan['price'],
                'currency' => $plan['currency'],
                'billing_period' => $plan['billing_period'],
                'description' => $plan['description'],
                'limits' => $plan['limits'],
                'display' => $plan['display'],
            ];
        }

        return response()->json([
            'success' => true,
            'data' => $result,
        ]);
    }

    /**
     * Get current organization's plan details
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function current(Request $request)
    {
        $user = Auth::user();
        $org = $user->org;
        
        if (!$org) {
            return response()->json([
                'success' => false,
                'error' => 'No organization found',
            ], 404);
        }

        $planSlug = $org->plan ?? 'basic';
        $plan = $this->planService->getPlan($planSlug);
        
        if (!$plan) {
            return response()->json([
                'success' => false,
                'error' => 'Plan not found',
            ], 404);
        }

        // Get current usage stats
        $userCount = $org->users()->count();
        $userLimit = $plan['limits']['users'];
        
        // Get invoice usage for current month
        $invoiceCount = DB::table('invoices')
            ->where('org_id', $org->id)
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)
            ->count();
        $invoiceLimit = $plan['limits']['invoices_per_month']; // null = unlimited

        return response()->json([
            'success' => true,
            'data' => [
                'plan' => [
                    'slug' => $planSlug,
                    'name' => $plan['name'],
                    'price' => $plan['price'],
                    'currency' => $plan['currency'],
                    'billing_period' => $plan['billing_period'],
                    'description' => $plan['description'],
                    'features' => $plan['features'],
                    'email_alerts' => $plan['email_alerts'],
                    'reports' => $plan['reports'],
                    'advanced_features' => $plan['advanced_features'],
                    'display' => $plan['display'],
                ],
                'usage' => [
                    'users' => [
                        'current' => $userCount,
                        'limit' => $userLimit,
                        'remaining' => max(0, $userLimit - $userCount),
                    ],
                    'invoices' => [
                        'current' => $invoiceCount,
                        'limit' => $invoiceLimit,
                        'remaining' => $invoiceLimit !== null ? max(0, $invoiceLimit - $invoiceCount) : null,
                    ],
                ],
                'upgrade_available' => $this->planService->getUpgradeSuggestion($planSlug),
            ],
        ]);
    }

    /**
     * Get plan comparison for upgrade display
     * 
     * @return \Illuminate\Http\JsonResponse
     */
    public function comparison()
    {
        $comparison = $this->planService->getPlanComparison();

        return response()->json([
            'success' => true,
            'data' => $comparison,
        ]);
    }

    /**
     * Check if current org can access a feature
     * 
     * @param Request $request
     * @param string $feature
     * @return \Illuminate\Http\JsonResponse
     */
    public function checkFeature(Request $request, string $feature)
    {
        $user = Auth::user();
        $org = $user->org;
        
        if (!$org) {
            return response()->json([
                'success' => false,
                'error' => 'No organization found',
            ], 404);
        }

        $canAccess = $this->planService->orgCanAccessFeature($org, $feature);
        $planSlug = $org->plan ?? 'basic';

        return response()->json([
            'success' => true,
            'data' => [
                'feature' => $feature,
                'accessible' => $canAccess,
                'current_plan' => $planSlug,
                'required_plan' => $canAccess ? null : config("plans.feature_gates.{$feature}"),
            ],
        ]);
    }

    /**
     * Get available reports for current org's plan
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function reports(Request $request)
    {
        $user = Auth::user();
        $org = $user->org;
        
        if (!$org) {
            return response()->json([
                'success' => false,
                'error' => 'No organization found',
            ], 404);
        }

        $planSlug = $org->plan ?? 'basic';
        $reports = $this->planService->getReportsWithAccess($planSlug);

        return response()->json([
            'success' => true,
            'data' => [
                'plan' => $planSlug,
                'can_export_csv' => $this->planService->canExportCsv($planSlug),
                'reports' => array_values($reports),
            ],
        ]);
    }

    /**
     * Request plan upgrade (placeholder for payment integration)
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function requestUpgrade(Request $request)
    {
        $request->validate([
            'plan' => 'required|string|in:basic,growth',
        ]);

        $user = Auth::user();
        $org = $user->org;
        
        if (!$org) {
            return response()->json([
                'success' => false,
                'error' => 'No organization found',
            ], 404);
        }

        $targetPlan = $request->input('plan');
        $currentPlan = $org->plan ?? 'basic';

        // Check if it's actually an upgrade
        if (!$this->planService->isPlanAtLeast($targetPlan, $currentPlan) || $targetPlan === $currentPlan) {
            return response()->json([
                'success' => false,
                'error' => 'Invalid upgrade request',
            ], 400);
        }

        // Redirect to subscription checkout for upgrade
        return response()->json([
            'success' => true,
            'message' => 'Please proceed to checkout to complete your upgrade.',
            'data' => [
                'current_plan' => $currentPlan,
                'requested_plan' => $targetPlan,
                'action' => 'checkout',
                'redirect' => '/settings?payment=upgrade&plan=' . $targetPlan,
            ],
        ]);
    }

    /**
     * Development-only: Switch tier instantly without payment
     * 
     * WARNING: Remove this endpoint before production deployment!
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function switchDev(Request $request)
    {
        $request->validate([
            'plan' => 'required|string|in:basic,growth',
        ]);

        $user = Auth::user();
        $org = $user->org;
        
        if (!$org) {
            return response()->json([
                'success' => false,
                'error' => 'No organization found',
            ], 404);
        }

        $targetPlan = $request->input('plan');
        $currentPlan = $org->plan ?? 'basic';

        // Update organization plan directly
        $org->plan = $targetPlan;
        $org->save();

        return response()->json([
            'success' => true,
            'message' => "Plan switched from {$currentPlan} to {$targetPlan}",
            'data' => [
                'previous_plan' => $currentPlan,
                'current_plan' => $targetPlan,
            ],
        ]);
    }
}
