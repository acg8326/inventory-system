<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * Reports Controller
 * 
 * Provides various business intelligence and reporting endpoints for organizations.
 * All reports are scoped to the authenticated user's organization and respect
 * middleware security layers including module guards for feature access.
 * 
 * Available reports:
 * - Sales summary (daily sales totals)
 * - Inventory status (stock levels and reorder alerts)
 * - Top products analysis (future implementation)
 * - Customer insights (future implementation)
 * 
 * @author GoSevia Development Team
 * @version 1.0
 */
class ReportsController extends Controller
{
    /**
     * Sales Summary Report
     * 
     * Generates a daily sales summary showing total sales amounts grouped by date.
     * This report helps track sales performance over time and identify trends.
     * 
     * The report includes:
     * - Daily sales totals from finalized invoices
     * - Date-ordered results for easy trend analysis
     * - Organization-scoped data only
     * 
     * @param Request $request HTTP request containing org_id in attributes (set by middleware)
     * @return JsonResponse Array of daily sales data
     * 
     * @example Response:
     * [
     *   {
     *     "d": "2025-10-20",
     *     "total": 1250.75
     *   },
     *   {
     *     "d": "2025-10-21",
     *     "total": 875.50
     *   },
     *   {
     *     "d": "2025-10-22",
     *     "total": 2100.25
     *   }
     * ]
     * 
     * Business Use Cases:
     * - Daily sales performance tracking
     * - Revenue trend analysis
     * - Period-over-period comparison
     * - Sales team performance monitoring
     */
    public function salesSummary(Request $request): JsonResponse
    {
        // Get organization ID from middleware (LoadOrgSettings)
        $orgId = $request->attributes->get('org_id');
        
        // Get date range parameter (default to 30 days)
        $days = $request->input('days', 30);
        $startDate = now()->subDays($days)->startOfDay();
        
        // Query daily sales totals for this organization
        $salesData = DB::table('invoices')
            ->selectRaw('DATE(created_at) as d, SUM(grand_total) as total, COUNT(*) as invoice_count')
            ->where('org_id', $orgId)
            ->where('status', 'final') // Only include finalized invoices in sales reports
            ->where('created_at', '>=', $startDate)
            ->groupBy('d')
            ->orderBy('d', 'desc')
            ->get();
        
        // Debug logging
        \Log::info('Sales Summary Query Debug', [
            'org_id' => $orgId,
            'days' => $days,
            'start_date' => $startDate,
            'total_records' => $salesData->count(),
            'sample_data' => $salesData->take(3)
        ]);
        
        // Also check if we have any finalized invoices at all
        $totalFinalInvoices = DB::table('invoices')
            ->where('org_id', $orgId)
            ->where('status', 'final')
            ->count();
            
        \Log::info('Total finalized invoices for org', [
            'org_id' => $orgId,
            'count' => $totalFinalInvoices
        ]);
        
        return response()->json($salesData);
    }
    
    /**
     * Inventory Status Report
     * 
     * Provides current inventory levels and reorder alerts for all products.
     * This report helps with inventory management and identifies products
     * that need restocking.
     * 
     * The report includes:
     * - Product ID and name
     * - Current quantity on hand
     * - Reorder level threshold
     * - Alphabetical sorting for easy browsing
     * 
     * @param Request $request HTTP request containing org_id in attributes
     * @return JsonResponse Array of inventory status data
     * 
     * @example Response:
     * [
     *   {
     *     "id": 1,
     *     "name": "Widget A",
     *     "qty_on_hand": 50,
     *     "reorder_level": 10
     *   },
     *   {
     *     "id": 3,
     *     "name": "Widget B",
     *     "qty_on_hand": 5,
     *     "reorder_level": 15
     *   }
     * ]
     * 
     * Business Use Cases:
     * - Stock level monitoring
     * - Reorder alerts (qty_on_hand <= reorder_level)
     * - Inventory planning
     * - Stockout prevention
     */
    public function inventoryStatus(Request $request): JsonResponse
    {
        // Get organization ID from middleware (LoadOrgSettings)
        $orgId = $request->attributes->get('org_id');
        
        // Query current inventory levels for this organization
        $inventoryData = DB::table('inventory')
            ->select('id', 'name', 'qty_on_hand', 'reorder_level')
            ->where('org_id', $orgId)
            ->orderBy('name') // Alphabetical order for easy browsing
            ->get();
        
        return response()->json($inventoryData);
    }
    
    /**
     * Top Products Report
     * 
     * Analyzes product performance to identify best-selling items.
     * This is a placeholder for future implementation that will include:
     * - Sales volume by product
     * - Revenue by product
     * - Growth trends
     * - Product performance rankings
     * 
     * @return JsonResponse Empty array (placeholder for future implementation)
     * 
     * @todo Implement product performance analysis
     * @todo Add date range filtering
     * @todo Include quantity sold and revenue metrics
     * @todo Add product category grouping
     * 
     * Future Response Example:
     * [
     *   {
     *     "product_id": 1,
     *     "product_name": "Widget A",
     *     "total_sold": 150,
     *     "total_revenue": 7500.00,
     *     "avg_price": 50.00,
     *     "growth_rate": 15.5
     *   }
     * ]
     */
    public function productsTop(): JsonResponse
    {
        // Placeholder for future implementation
        // Will analyze sales data to identify top-performing products
        return response()->json([]);
    }
    
    /**
     * Customer Insights Report
     * 
     * Provides customer behavior analysis and insights.
     * This is a placeholder for future implementation that will include:
     * - Customer lifetime value
     * - Purchase frequency
     * - Average order value
     * - Customer segmentation
     * - Retention analysis
     * 
     * @return JsonResponse Empty array (placeholder for future implementation)
     * 
     * @todo Implement customer behavior analysis
     * @todo Add customer segmentation logic
     * @todo Include purchase pattern analysis
     * @todo Add customer retention metrics
     * 
     * Future Response Example:
     * [
     *   {
     *     "client_id": 1,
     *     "client_name": "ABC Company",
     *     "total_orders": 25,
     *     "total_spent": 12500.00,
     *     "avg_order_value": 500.00,
     *     "last_order_date": "2025-10-20",
     *     "customer_segment": "high_value"
     *   }
     * ]
     */
    public function customersInsights(): JsonResponse
    {
        // Placeholder for future implementation
        // Will analyze customer data to provide business insights
        return response()->json([]);
    }
    
    /**
     * Low Stock Alert Report
     * 
     * Additional helper method to identify products that need immediate attention
     * based on reorder levels. This is useful for proactive inventory management.
     * 
     * @param Request $request HTTP request containing org_id
     * @return JsonResponse Array of products below reorder level
     * 
     * @example Response:
     * [
     *   {
     *     "id": 3,
     *     "name": "Widget B",
     *     "qty_on_hand": 5,
     *     "reorder_level": 15,
     *     "shortage": 10,
     *     "urgency": "critical"
     *   }
     * ]
     */
    public function lowStockAlert(Request $request): JsonResponse
    {
        // Get organization ID from middleware
        $orgId = $request->attributes->get('org_id');
        
        // Find products below reorder level
        $lowStockItems = DB::table('inventory')
            ->select('id', 'name', 'qty_on_hand', 'reorder_level')
            ->where('org_id', $orgId)
            ->whereRaw('qty_on_hand <= reorder_level')
            ->orderBy('qty_on_hand') // Most critical items first
            ->get()
            ->map(function ($item) {
                // Calculate shortage and urgency level
                $shortage = $item->reorder_level - $item->qty_on_hand;
                $urgency = $item->qty_on_hand <= 0 ? 'critical' : 
                          ($item->qty_on_hand <= ($item->reorder_level * 0.5) ? 'high' : 'medium');
                
                return [
                    'id' => $item->id,
                    'name' => $item->name,
                    'qty_on_hand' => $item->qty_on_hand,
                    'reorder_level' => $item->reorder_level,
                    'shortage' => $shortage,
                    'urgency' => $urgency
                ];
            });
        
        return response()->json($lowStockItems);
    }
    
    /**
     * Revenue Summary Report
     * 
     * Provides monthly revenue summary with growth calculations
     * 
     * @param Request $request HTTP request with optional date parameters
     * @return JsonResponse Monthly revenue data with growth metrics
     */
    public function revenueSummary(Request $request): JsonResponse
    {
        $orgId = $request->attributes->get('org_id');
        
        // Get number of months parameter (default to 12)
        $months = $request->input('months', 12);
        $startDate = now()->subMonths($months);
        
        // Get monthly revenue for the specified period
        $monthlyRevenue = DB::table('invoices')
            ->selectRaw('
                DATE_FORMAT(created_at, "%Y-%m") as month,
                SUM(grand_total) as revenue,
                COUNT(*) as invoice_count,
                AVG(grand_total) as avg_invoice_value
            ')
            ->where('org_id', $orgId)
            ->where('status', 'final')
            ->where('created_at', '>=', $startDate)
            ->groupBy('month')
            ->orderBy('month', 'desc')
            ->get();
        
        // Debug logging
        \Log::info('Revenue Summary Query Debug', [
            'org_id' => $orgId,
            'months' => $months,
            'start_date' => $startDate,
            'total_records' => $monthlyRevenue->count(),
            'sample_data' => $monthlyRevenue->take(3)
        ]);
        
        return response()->json($monthlyRevenue);
    }
}