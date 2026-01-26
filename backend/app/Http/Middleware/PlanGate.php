<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\PlanService;

class PlanGate
{
    protected $planService;

    public function __construct(PlanService $planService)
    {
        $this->planService = $planService;
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        $orgId = $request->attributes->get('org_id');
        $org = DB::table('orgs')->where('id', $orgId)->first();
        
        if (!$org) {
            return $next($request);
        }

        $planSlug = $org->plan ?? 'basic';

        // Check manual price editing (Growth+ feature)
        if ($request->input('attempt_price_edit') ?? false) {
            if (!$this->planService->planHasFeature($planSlug, 'manual_price_editing')) {
                return response()->json([
                    'error' => 'feature_locked',
                    'feature' => 'manual_price_editing',
                    'message' => 'Manual price editing requires Growth plan or higher',
                    'required_plan' => 'growth',
                    'current_plan' => $planSlug,
                ], 403);
            }
        }

        // Check bulk import access
        if ($request->is('api/import/*') || $request->is('api/*/import') || $request->is('api/*/bulk-import')) {
            if (!$this->planService->planHasFeature($planSlug, 'bulk_import')) {
                return response()->json([
                    'error' => 'feature_locked',
                    'feature' => 'bulk_import',
                    'message' => 'Bulk import requires Growth plan or higher',
                    'required_plan' => 'growth',
                    'current_plan' => $planSlug,
                ], 403);
            }
        }

        // Check CSV export access
        if ($request->has('export') && $request->input('export') === 'csv') {
            if (!$this->planService->canExportCsv($planSlug)) {
                return response()->json([
                    'error' => 'feature_locked',
                    'feature' => 'csv_export',
                    'message' => 'CSV export requires Growth plan or higher',
                    'required_plan' => 'growth',
                    'current_plan' => $planSlug,
                ], 403);
            }
        }

        // Check template editing access
        if ($request->input('edit_template') ?? false) {
            if (!$this->planService->planHasFeature($planSlug, 'template_editor')) {
                return response()->json([
                    'error' => 'feature_locked',
                    'feature' => 'template_editor',
                    'message' => 'Invoice template editing requires Growth plan or higher',
                    'required_plan' => 'growth',
                    'current_plan' => $planSlug,
                ], 403);
            }
        }

        // Check enhanced reports access
        $enhancedReports = ['sales_summary', 'revenue_summary', 'inventory_status', 'top_products', 'customer_insights'];
        $reportType = $request->route('report') ?? $request->input('report_type');
        
        if ($reportType && in_array($reportType, $enhancedReports)) {
            if (!$this->planService->planHasFeature($planSlug, 'enhanced_reports')) {
                return response()->json([
                    'error' => 'feature_locked',
                    'feature' => 'enhanced_reports',
                    'message' => 'This report requires Growth plan or higher',
                    'required_plan' => 'growth',
                    'current_plan' => $planSlug,
                ], 403);
            }
        }

        // Store plan info in request for downstream use
        $request->attributes->set('org_plan', $planSlug);
        $request->attributes->set('plan_features', $this->planService->getPlan($planSlug));
        
        return $next($request);
    }
}
