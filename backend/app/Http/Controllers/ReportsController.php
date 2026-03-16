<?php

namespace App\Http\Controllers;

use App\Services\PlanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Reports Controller
 *
 * Provides various business intelligence and reporting endpoints for organizations.
 * All reports are scoped to the authenticated user's organization and respect
 * middleware security layers including module guards and plan gates for feature access.
 *
 * Standard reports (all plans): low_stock_alert, top_sales, top_clients
 * Enhanced reports (Growth+): sales_summary, revenue_summary, inventory_status, products_top, customers_insights
 *
 * @author GoSevia Development Team
 *
 * @version 1.0
 */
class ReportsController extends Controller
{
    protected PlanService $planService;

    public function __construct(PlanService $planService)
    {
        $this->planService = $planService;
    }

    /**
     * Check if the current org can access enhanced reports.
     * Returns a 403 JsonResponse if blocked, or null if access is allowed.
     */
    private function guardEnhancedReport(Request $request): ?JsonResponse
    {
        $orgId = $request->attributes->get('org_id');
        $org = \App\Models\Org::find($orgId);
        $planSlug = $org->plan ?? 'basic';

        if (! $this->planService->planHasFeature($planSlug, 'enhanced_reports')) {
            return response()->json([
                'error' => 'feature_locked',
                'feature' => 'enhanced_reports',
                'message' => 'This report requires the Growth plan or higher.',
                'required_plan' => 'growth',
                'current_plan' => $planSlug,
            ], 403);
        }

        return null;
    }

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
     * @param  Request  $request  HTTP request containing org_id in attributes (set by middleware)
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
        // Enhanced report — Growth plan required
        if ($blocked = $this->guardEnhancedReport($request)) {
            return $blocked;
        }

        // Get organization ID from middleware (LoadOrgSettings)
        $orgId = $request->attributes->get('org_id');

        // Get date range parameter (default to 30 days)
        $days = max(1, min(365, (int) $request->input('days', 30)));
        $startDate = now()->subDays($days)->startOfDay();

        // Query daily sales totals for this organization
        $salesData = DB::table('invoices')
            ->selectRaw('DATE(created_at) as d, SUM(grand_total) as total, COUNT(*) as invoice_count')
            ->where('org_id', $orgId)
            ->whereIn('status', ['unpaid', 'paid']) // Include unpaid and paid invoices in sales reports
            ->where('created_at', '>=', $startDate)
            ->groupBy('d')
            ->orderBy('d', 'desc')
            ->get();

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
     * @param  Request  $request  HTTP request containing org_id in attributes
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
        // Enhanced report — Growth plan required
        if ($blocked = $this->guardEnhancedReport($request)) {
            return $blocked;
        }

        // Get organization ID from middleware (LoadOrgSettings)
        $orgId = $request->attributes->get('org_id');

        // Query current inventory levels for this organization
        $inventoryData = DB::table('inventory')
            ->select('id', 'name', 'qty_on_hand', 'reorder_level', 'catalog_price')
            ->where('org_id', $orgId)
            ->orderBy('name') // Alphabetical order for easy browsing
            ->get();

        return response()->json($inventoryData);
    }

    /**
     * Top Products Report
     *
     * Analyzes product performance to identify best-selling items.
     * Includes sales volume, revenue, and performance rankings.
     *
     * @param  Request  $request  HTTP request containing org_id
     * @return JsonResponse Array of top products by sales
     */
    public function productsTop(Request $request): JsonResponse
    {
        // Enhanced report — Growth plan required
        if ($blocked = $this->guardEnhancedReport($request)) {
            return $blocked;
        }

        $orgId = $request->attributes->get('org_id');
        $days = max(1, min(365, (int) $request->input('days', 30)));
        $limit = max(1, min(100, (int) $request->input('limit', 10)));
        $startDate = now()->subDays($days)->startOfDay();

        // Get top products by quantity sold and revenue
        $topProducts = DB::table('invoice_lines')
            ->join('invoices', 'invoice_lines.invoice_id', '=', 'invoices.id')
            ->join('inventory', 'invoice_lines.product_id', '=', 'inventory.id')
            ->where('inventory.org_id', $orgId)
            ->select(
                'inventory.id as product_id',
                'inventory.name as product_name',
                'inventory.sku',
                'inventory.category',
                DB::raw('SUM(invoice_lines.qty) as total_sold'),
                DB::raw('SUM(invoice_lines.qty * invoice_lines.final_price) as total_revenue'),
                DB::raw('AVG(invoice_lines.final_price) as avg_price'),
                DB::raw('COUNT(DISTINCT invoices.id) as order_count')
            )
            ->where('invoices.org_id', $orgId)
            ->whereIn('invoices.status', ['unpaid', 'paid'])
            ->where('invoices.created_at', '>=', $startDate)
            ->groupBy('inventory.id', 'inventory.name', 'inventory.sku', 'inventory.category')
            ->orderBy('total_revenue', 'desc')
            ->limit($limit)
            ->get();

        // Calculate rank and format response
        $result = $topProducts->map(function ($product, $index) {
            return [
                'rank' => $index + 1,
                'product_id' => $product->product_id,
                'product_name' => $product->product_name,
                'sku' => $product->sku,
                'category' => $product->category,
                'total_sold' => (int) $product->total_sold,
                'total_revenue' => round((float) $product->total_revenue, 2),
                'avg_price' => round((float) $product->avg_price, 2),
                'order_count' => (int) $product->order_count,
            ];
        });

        return response()->json($result);
    }

    /**
     * Customer Insights Report
     *
     * Provides customer behavior analysis including lifetime value,
     * purchase frequency, and customer segmentation.
     *
     * @param  Request  $request  HTTP request containing org_id
     * @return JsonResponse Array of customer insights data
     */
    public function customersInsights(Request $request): JsonResponse
    {
        // Enhanced report — Growth plan required
        if ($blocked = $this->guardEnhancedReport($request)) {
            return $blocked;
        }

        $orgId = $request->attributes->get('org_id');
        $days = max(1, min(365, (int) $request->input('days', 365)));
        $limit = max(1, min(100, (int) $request->input('limit', 20)));
        $startDate = now()->subDays($days)->startOfDay();

        // Get customer insights with purchase behavior
        $customerData = DB::table('clients')
            ->leftJoin('invoices', function ($join) use ($orgId, $startDate) {
                $join->on('clients.id', '=', 'invoices.client_id')
                    ->where('invoices.org_id', '=', $orgId)
                    ->whereIn('invoices.status', ['unpaid', 'paid'])
                    ->where('invoices.created_at', '>=', $startDate);
            })
            ->select(
                'clients.id as client_id',
                'clients.name as client_name',
                'clients.email',
                'clients.phone',
                DB::raw('COUNT(DISTINCT invoices.id) as total_orders'),
                DB::raw('COALESCE(SUM(invoices.grand_total), 0) as total_spent'),
                DB::raw('COALESCE(AVG(invoices.grand_total), 0) as avg_order_value'),
                DB::raw('MAX(invoices.created_at) as last_order_date'),
                DB::raw('MIN(invoices.created_at) as first_order_date')
            )
            ->where('clients.org_id', $orgId)
            ->groupBy('clients.id', 'clients.name', 'clients.email', 'clients.phone')
            ->orderBy('total_spent', 'desc')
            ->limit($limit)
            ->get();

        // Calculate customer segments and additional metrics
        $result = $customerData->map(function ($customer) {
            $totalSpent = (float) $customer->total_spent;
            $orderCount = (int) $customer->total_orders;

            // Determine customer segment based on spending
            $segment = 'new';
            if ($totalSpent >= 50000) {
                $segment = 'vip';
            } elseif ($totalSpent >= 20000) {
                $segment = 'high_value';
            } elseif ($totalSpent >= 5000) {
                $segment = 'regular';
            } elseif ($orderCount > 0) {
                $segment = 'occasional';
            }

            // Calculate days since last order
            $daysSinceLastOrder = $customer->last_order_date
                ? now()->diffInDays($customer->last_order_date)
                : null;

            // Determine activity status
            $status = 'active';
            if ($daysSinceLastOrder === null) {
                $status = 'no_orders';
            } elseif ($daysSinceLastOrder > 180) {
                $status = 'inactive';
            } elseif ($daysSinceLastOrder > 90) {
                $status = 'at_risk';
            }

            return [
                'client_id' => $customer->client_id,
                'client_name' => $customer->client_name,
                'email' => $customer->email,
                'phone' => $customer->phone,
                'total_orders' => $orderCount,
                'total_spent' => round($totalSpent, 2),
                'avg_order_value' => round((float) $customer->avg_order_value, 2),
                'last_order_date' => $customer->last_order_date,
                'first_order_date' => $customer->first_order_date,
                'days_since_last_order' => $daysSinceLastOrder,
                'customer_segment' => $segment,
                'status' => $status,
            ];
        });

        return response()->json($result);
    }

    /**
     * Top Sales Report
     *
     * Shows highest value invoices/sales transactions.
     * Useful for identifying large deals and sales patterns.
     *
     * @param  Request  $request  HTTP request containing org_id
     * @return JsonResponse Array of top sales by value
     */
    public function topSales(Request $request): JsonResponse
    {
        $orgId = $request->attributes->get('org_id');
        $days = max(1, min(365, (int) $request->input('days', 30)));
        $limit = max(1, min(100, (int) $request->input('limit', 10)));
        $startDate = now()->subDays($days)->startOfDay();

        $topSales = DB::table('invoices')
            ->join('clients', 'invoices.client_id', '=', 'clients.id')
            ->select(
                'invoices.id',
                'invoices.invoice_number',
                'clients.name as client_name',
                'invoices.grand_total',
                'invoices.subtotal',
                'invoices.tax_total',
                'invoices.discount_total',
                'invoices.created_at',
                'invoices.status',
                DB::raw('(SELECT COUNT(*) FROM invoice_lines WHERE invoice_id = invoices.id) as line_count')
            )
            ->where('invoices.org_id', $orgId)
            ->whereIn('invoices.status', ['unpaid', 'paid'])
            ->where('invoices.created_at', '>=', $startDate)
            ->orderBy('invoices.grand_total', 'desc')
            ->limit($limit)
            ->get();

        $result = $topSales->map(function ($sale, $index) {
            return [
                'rank' => $index + 1,
                'invoice_id' => $sale->id,
                'invoice_number' => $sale->invoice_number,
                'client_name' => $sale->client_name,
                'grand_total' => round((float) $sale->grand_total, 2),
                'subtotal' => round((float) $sale->subtotal, 2),
                'tax_total' => round((float) $sale->tax_total, 2),
                'discount_total' => round((float) $sale->discount_total, 2),
                'line_count' => (int) $sale->line_count,
                'date' => $sale->created_at,
            ];
        });

        return response()->json($result);
    }

    /**
     * Top Clients Report
     *
     * Shows clients with highest total revenue.
     * Useful for identifying key accounts and VIP customers.
     *
     * @param  Request  $request  HTTP request containing org_id
     * @return JsonResponse Array of top clients by revenue
     */
    public function topClients(Request $request): JsonResponse
    {
        $orgId = $request->attributes->get('org_id');
        $days = max(1, min(365, (int) $request->input('days', 30)));
        $limit = max(1, min(100, (int) $request->input('limit', 10)));
        $startDate = now()->subDays($days)->startOfDay();

        $topClients = DB::table('clients')
            ->leftJoin('invoices', function ($join) use ($orgId, $startDate) {
                $join->on('clients.id', '=', 'invoices.client_id')
                    ->where('invoices.org_id', '=', $orgId)
                    ->whereIn('invoices.status', ['unpaid', 'paid'])
                    ->where('invoices.created_at', '>=', $startDate);
            })
            ->select(
                'clients.id',
                'clients.name',
                'clients.email',
                'clients.phone',
                DB::raw('COALESCE(SUM(invoices.grand_total), 0) as total_revenue'),
                DB::raw('COUNT(DISTINCT invoices.id) as invoice_count'),
                DB::raw('COALESCE(AVG(invoices.grand_total), 0) as avg_invoice_value'),
                DB::raw('MAX(invoices.created_at) as last_purchase')
            )
            ->where('clients.org_id', $orgId)
            ->groupBy('clients.id', 'clients.name', 'clients.email', 'clients.phone')
            ->having('total_revenue', '>', 0)
            ->orderBy('total_revenue', 'desc')
            ->limit($limit)
            ->get();

        $result = $topClients->map(function ($client, $index) {
            return [
                'rank' => $index + 1,
                'client_id' => $client->id,
                'client_name' => $client->name,
                'email' => $client->email,
                'phone' => $client->phone,
                'total_revenue' => round((float) $client->total_revenue, 2),
                'invoice_count' => (int) $client->invoice_count,
                'avg_invoice_value' => round((float) $client->avg_invoice_value, 2),
                'last_purchase' => $client->last_purchase,
            ];
        });

        return response()->json($result);
    }

    /**
     * Low Stock Alert Report
     *
     * Additional helper method to identify products that need immediate attention
     * based on reorder levels. This is useful for proactive inventory management.
     *
     * @param  Request  $request  HTTP request containing org_id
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
                    'urgency' => $urgency,
                ];
            });

        return response()->json($lowStockItems);
    }

    /**
     * Revenue Summary Report
     *
     * Provides monthly revenue summary with growth calculations
     *
     * @param  Request  $request  HTTP request with optional date parameters
     * @return JsonResponse Monthly revenue data with growth metrics
     */
    public function revenueSummary(Request $request): JsonResponse
    {
        // Enhanced report — Growth plan required
        if ($blocked = $this->guardEnhancedReport($request)) {
            return $blocked;
        }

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
            ->whereIn('status', ['unpaid', 'paid'])
            ->where('created_at', '>=', $startDate)
            ->groupBy('month')
            ->orderBy('month', 'desc')
            ->get();

        return response()->json($monthlyRevenue);
    }

    /**
     * Inventory Turnover Report
     *
     * Calculates inventory turnover using quantity-based formula:
     *   Turnover = Total Quantity Sold / Average Inventory
     *   Average Inventory = (Beginning Stock + Ending Stock) / 2
     *   Beginning Stock = Ending Stock + Total Sold (approximation)
     *
     * @param  Request  $request  HTTP request containing org_id
     * @return JsonResponse Turnover metrics
     */
    public function inventoryTurnover(Request $request): JsonResponse
    {
        if ($blocked = $this->guardEnhancedReport($request)) {
            return $blocked;
        }

        $orgId = $request->attributes->get('org_id');
        $days = max(1, min(365, (int) $request->input('days', 30)));
        $startDate = now()->subDays($days)->startOfDay();

        // Total quantity sold from finalized invoices in the period
        $totalSold = (int) DB::table('invoice_lines')
            ->join('invoices', 'invoice_lines.invoice_id', '=', 'invoices.id')
            ->where('invoices.org_id', $orgId)
            ->whereIn('invoices.status', ['unpaid', 'paid'])
            ->where('invoices.created_at', '>=', $startDate)
            ->sum('invoice_lines.qty');

        // Current total stock (ending inventory)
        $endingStock = (int) DB::table('inventory')
            ->where('org_id', $orgId)
            ->sum('qty_on_hand');

        // Beginning stock = ending stock + what was sold in the period
        $beginningStock = $endingStock + $totalSold;

        // Average inventory = (beginning + ending) / 2
        $avgInventory = ($beginningStock + $endingStock) / 2;

        // Turnover = total sold / average inventory
        $turnover = $avgInventory > 0 ? round($totalSold / $avgInventory, 2) : 0;

        return response()->json([
            'turnover' => $turnover,
            'total_sold' => $totalSold,
            'beginning_stock' => $beginningStock,
            'ending_stock' => $endingStock,
            'avg_inventory' => round($avgInventory, 1),
            'days' => $days,
        ]);
    }
}
