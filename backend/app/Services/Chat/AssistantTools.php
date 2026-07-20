<?php

namespace App\Services\Chat;

use Anthropic\Lib\Tools\BetaRunnableTool;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Assistant Tools
 *
 * The full catalogue of read-only, org-scoped tools the chatbot can call —
 * covering every gosevia module: business overview, account/plan, invoices,
 * revenue & reports, clients, inventory, payments, and team.
 *
 * SECURITY: every query is scoped to the $orgId passed in by the controller
 * (derived from the authenticated session), never from model input. These tools
 * are strictly read-only; they never mutate data.
 */
class AssistantTools
{
    /**
     * Build the tool set bound to a single organization.
     *
     * @return BetaRunnableTool[]
     */
    public function forOrg(int $orgId): array
    {
        return [
            $this->businessOverview($orgId),
            $this->accountStatus($orgId),
            $this->listInvoices($orgId),
            $this->listOverdueInvoices($orgId),
            $this->getInvoiceDetails($orgId),
            $this->revenueSummary($orgId),
            $this->salesSummary($orgId),
            $this->topClients($orgId),
            $this->topProducts($orgId),
            $this->searchClients($orgId),
            $this->clientSummary($orgId),
            $this->searchInventory($orgId),
            $this->inventoryItem($orgId),
            $this->lowStockItems($orgId),
            $this->recentPayments($orgId),
            $this->teamMembers($orgId),
        ];
    }

    // ─── Overview & account ────────────────────────────────────────────────

    private function businessOverview(int $orgId): BetaRunnableTool
    {
        return $this->tool(
            'get_business_overview',
            'Get a high-level snapshot of the business right now: counts of overdue invoices, '
                .'low-stock and out-of-stock items, total clients, and revenue collected this month. '
                .'Call this for broad questions like "how is my business doing?" or "give me a summary".',
            [],
            function () use ($orgId) {
                $monthStart = now()->startOfMonth()->toDateString();
                $monthEnd = now()->endOfMonth()->toDateString();

                return $this->json([
                    'overdue_invoices' => DB::table('invoices')->where('org_id', $orgId)
                        ->whereIn('status', ['unpaid', 'overdue'])->whereNotNull('due_date')
                        ->whereDate('due_date', '<', now()->toDateString())->count(),
                    'unpaid_invoices' => DB::table('invoices')->where('org_id', $orgId)
                        ->where('status', 'unpaid')->count(),
                    'draft_invoices' => DB::table('invoices')->where('org_id', $orgId)
                        ->where('status', 'draft')->count(),
                    'out_of_stock_items' => DB::table('inventory')->where('org_id', $orgId)
                        ->where('qty_on_hand', '<=', 0)->count(),
                    'low_stock_items' => DB::table('inventory')->where('org_id', $orgId)
                        ->where('qty_on_hand', '>', 0)
                        ->whereColumn('qty_on_hand', '<=', 'low_stock_threshold')->count(),
                    'total_clients' => DB::table('clients')->where('org_id', $orgId)->count(),
                    'revenue_this_month' => (float) DB::table('invoices')->where('org_id', $orgId)
                        ->where('status', 'paid')->whereBetween('paid_at', [$monthStart, $monthEnd])
                        ->sum('grand_total'),
                ]);
            },
        );
    }

    private function accountStatus(int $orgId): BetaRunnableTool
    {
        return $this->tool(
            'get_account_status',
            'Get the organization\'s plan, subscription status, trial info, business type, and which '
                .'feature modules are enabled. Call this for questions about the plan, billing status, '
                .'trial days left, or whether a feature is available.',
            [],
            function () use ($orgId) {
                $org = DB::table('orgs')->where('id', $orgId)
                    ->first(['name', 'plan', 'subscription_status', 'trial_ends_at', 'paid_until']);
                if (! $org) {
                    return $this->json(['found' => false]);
                }
                $settings = DB::table('org_settings')->where('org_id', $orgId)->first();

                $trialDaysLeft = null;
                if ($org->subscription_status === 'trial' && $org->trial_ends_at) {
                    $trialDaysLeft = max(0, now()->startOfDay()->diffInDays(Carbon::parse($org->trial_ends_at), false));
                }

                return $this->json([
                    'organization' => $org->name,
                    'plan' => $org->plan,
                    'subscription_status' => $org->subscription_status,
                    'trial_ends_at' => $org->trial_ends_at,
                    'trial_days_left' => $trialDaysLeft,
                    'paid_until' => $org->paid_until,
                    'business_type' => $settings->business_type ?? null,
                    'modules' => $settings ? [
                        'invoices_enabled' => (bool) $settings->invoices_enabled,
                        'customer_reports_enabled' => (bool) $settings->customer_reports_enabled,
                        'enhanced_reports_enabled' => (bool) $settings->enhanced_reports_enabled,
                        'low_stock_alerts_enabled' => (bool) $settings->low_stock_alerts_enabled,
                    ] : null,
                ]);
            },
        );
    }

    // ─── Invoices ──────────────────────────────────────────────────────────

    private function listInvoices(int $orgId): BetaRunnableTool
    {
        return $this->tool(
            'list_invoices',
            'List recent invoices for the organization, optionally filtered by status '
                .'(draft, unpaid, paid, overdue). Call this for "show my invoices", "recent invoices", '
                .'or status-specific listings.',
            [
                'status' => ['type' => 'string', 'enum' => ['draft', 'unpaid', 'paid', 'overdue'], 'description' => 'Optional status filter.'],
                'limit' => ['type' => 'integer', 'description' => 'Max rows (default 25, max 100).'],
            ],
            function (array $in) use ($orgId) {
                $limit = max(1, min(100, (int) ($in['limit'] ?? 25)));
                $q = DB::table('invoices')->where('org_id', $orgId);
                if (! empty($in['status'])) {
                    $q->where('status', $in['status']);
                }
                $rows = $q->orderByDesc('id')->limit($limit)
                    ->get(['invoice_number', 'client_id', 'status', 'invoice_date', 'due_date', 'grand_total']);

                return $this->json(['count' => $rows->count(), 'invoices' => $rows]);
            },
        );
    }

    private function listOverdueInvoices(int $orgId): BetaRunnableTool
    {
        return $this->tool(
            'list_overdue_invoices',
            'List overdue (unpaid and past due date) invoices. Call this for questions about overdue, '
                .'late, or unpaid-past-due invoices.',
            ['limit' => ['type' => 'integer', 'description' => 'Max rows (default 25).']],
            function (array $in) use ($orgId) {
                $limit = max(1, min(100, (int) ($in['limit'] ?? 25)));
                $rows = DB::table('invoices')->where('org_id', $orgId)
                    ->whereIn('status', ['unpaid', 'overdue'])->whereNotNull('due_date')
                    ->whereDate('due_date', '<', now()->startOfDay())
                    ->orderBy('due_date')->limit($limit)
                    ->get(['invoice_number', 'client_id', 'grand_total', 'due_date', 'status']);

                return $this->json(['count' => $rows->count(), 'invoices' => $rows]);
            },
        );
    }

    private function getInvoiceDetails(int $orgId): BetaRunnableTool
    {
        return $this->tool(
            'get_invoice_details',
            'Look up one invoice by its invoice number, including client and line items. Call this when '
                .'the user asks about a specific invoice.',
            ['invoice_number' => ['type' => 'string', 'description' => 'The invoice number.', 'required' => true]],
            function (array $in) use ($orgId) {
                $number = trim((string) ($in['invoice_number'] ?? ''));
                if ($number === '') {
                    return $this->json(['error' => 'invoice_number is required']);
                }
                $invoice = DB::table('invoices')->where('org_id', $orgId)
                    ->where('invoice_number', $number)
                    ->first(['id', 'invoice_number', 'client_id', 'status', 'invoice_date', 'due_date', 'terms', 'grand_total']);
                if (! $invoice) {
                    return $this->json(['found' => false]);
                }
                $client = DB::table('clients')->where('org_id', $orgId)->where('id', $invoice->client_id)
                    ->first(['name', 'email']);
                $lines = DB::table('invoice_lines')
                    ->leftJoin('inventory', 'invoice_lines.product_id', '=', 'inventory.id')
                    ->where('invoice_lines.invoice_id', $invoice->id)
                    ->get(['inventory.name as product', 'invoice_lines.qty', 'invoice_lines.final_price', 'invoice_lines.tax_rate']);

                return $this->json(['found' => true, 'invoice' => $invoice, 'client' => $client, 'lines' => $lines]);
            },
        );
    }

    // ─── Revenue & reports ───────────────────────────────────────────────────

    private function revenueSummary(int $orgId): BetaRunnableTool
    {
        return $this->tool(
            'get_revenue_summary',
            'Monthly revenue totals (sum of invoice grand totals for unpaid+paid invoices). Call this for '
                .'questions about revenue, income, or sales over time by month.',
            ['months' => ['type' => 'integer', 'description' => 'Months back to include (default 6, max 24).']],
            function (array $in) use ($orgId) {
                $months = max(1, min(24, (int) ($in['months'] ?? 6)));
                $rows = DB::table('invoices')
                    ->selectRaw('DATE_FORMAT(created_at, "%Y-%m") as month, SUM(grand_total) as revenue, COUNT(*) as invoice_count')
                    ->where('org_id', $orgId)->whereIn('status', ['unpaid', 'paid'])
                    ->where('created_at', '>=', now()->subMonths($months))
                    ->groupBy('month')->orderByDesc('month')->get();

                return $this->json(['months' => $rows]);
            },
        );
    }

    private function salesSummary(int $orgId): BetaRunnableTool
    {
        return $this->tool(
            'get_sales_summary',
            'Daily sales totals over a recent window. Call this for "sales this week/month" or daily '
                .'sales trends.',
            ['days' => ['type' => 'integer', 'description' => 'Days back to include (default 30, max 365).']],
            function (array $in) use ($orgId) {
                $days = max(1, min(365, (int) ($in['days'] ?? 30)));
                $rows = DB::table('invoices')
                    ->selectRaw('DATE(created_at) as day, SUM(grand_total) as total, COUNT(*) as invoice_count')
                    ->where('org_id', $orgId)->whereIn('status', ['unpaid', 'paid'])
                    ->where('created_at', '>=', now()->subDays($days)->startOfDay())
                    ->groupBy('day')->orderByDesc('day')->get();

                return $this->json([
                    'period_days' => $days,
                    'total' => (float) $rows->sum('total'),
                    'by_day' => $rows,
                ]);
            },
        );
    }

    private function topClients(int $orgId): BetaRunnableTool
    {
        return $this->tool(
            'get_top_clients',
            'Top clients ranked by revenue over a recent window. Call this for "best customers" or '
                .'"who spends the most".',
            [
                'days' => ['type' => 'integer', 'description' => 'Days back (default 365).'],
                'limit' => ['type' => 'integer', 'description' => 'How many clients (default 5, max 20).'],
            ],
            function (array $in) use ($orgId) {
                $days = max(1, min(365, (int) ($in['days'] ?? 365)));
                $limit = max(1, min(20, (int) ($in['limit'] ?? 5)));
                $start = now()->subDays($days)->startOfDay();
                $rows = DB::table('clients')
                    ->leftJoin('invoices', function ($j) use ($orgId, $start) {
                        $j->on('clients.id', '=', 'invoices.client_id')
                            ->where('invoices.org_id', '=', $orgId)
                            ->whereIn('invoices.status', ['unpaid', 'paid'])
                            ->where('invoices.created_at', '>=', $start);
                    })
                    ->where('clients.org_id', $orgId)
                    ->groupBy('clients.id', 'clients.name', 'clients.email')
                    ->havingRaw('COALESCE(SUM(invoices.grand_total), 0) > 0')
                    ->orderByRaw('COALESCE(SUM(invoices.grand_total), 0) DESC')
                    ->limit($limit)
                    ->get([
                        'clients.name', 'clients.email',
                        DB::raw('COALESCE(SUM(invoices.grand_total), 0) as total_revenue'),
                        DB::raw('COUNT(DISTINCT invoices.id) as invoice_count'),
                    ]);

                return $this->json(['clients' => $rows]);
            },
        );
    }

    private function topProducts(int $orgId): BetaRunnableTool
    {
        return $this->tool(
            'get_top_products',
            'Best-selling products/services by revenue over a recent window. Call this for "top products", '
                .'"best sellers", or "what sells most".',
            [
                'days' => ['type' => 'integer', 'description' => 'Days back (default 365).'],
                'limit' => ['type' => 'integer', 'description' => 'How many items (default 5, max 20).'],
            ],
            function (array $in) use ($orgId) {
                $days = max(1, min(365, (int) ($in['days'] ?? 365)));
                $limit = max(1, min(20, (int) ($in['limit'] ?? 5)));
                $start = now()->subDays($days)->startOfDay();
                $rows = DB::table('invoice_lines')
                    ->join('invoices', 'invoice_lines.invoice_id', '=', 'invoices.id')
                    ->join('inventory', 'invoice_lines.product_id', '=', 'inventory.id')
                    ->where('invoices.org_id', $orgId)
                    ->whereIn('invoices.status', ['unpaid', 'paid'])
                    ->where('invoices.created_at', '>=', $start)
                    ->groupBy('inventory.id', 'inventory.name', 'inventory.sku')
                    ->orderByRaw('SUM(invoice_lines.qty * invoice_lines.final_price) DESC')
                    ->limit($limit)
                    ->get([
                        'inventory.name', 'inventory.sku',
                        DB::raw('SUM(invoice_lines.qty) as total_sold'),
                        DB::raw('SUM(invoice_lines.qty * invoice_lines.final_price) as total_revenue'),
                    ]);

                return $this->json(['products' => $rows]);
            },
        );
    }

    // ─── Clients ───────────────────────────────────────────────────────────

    private function searchClients(int $orgId): BetaRunnableTool
    {
        return $this->tool(
            'search_clients',
            'Search clients by name or email. Call this when the user references a client by name or asks '
                .'who a client is.',
            ['query' => ['type' => 'string', 'description' => 'Name or email fragment.', 'required' => true]],
            function (array $in) use ($orgId) {
                $q = trim((string) ($in['query'] ?? ''));
                if ($q === '') {
                    return $this->json(['error' => 'query is required']);
                }
                $rows = DB::table('clients')->where('org_id', $orgId)
                    ->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"))
                    ->orderBy('name')->limit(20)->get(['id', 'name', 'email', 'phone']);

                return $this->json(['count' => $rows->count(), 'clients' => $rows]);
            },
        );
    }

    private function clientSummary(int $orgId): BetaRunnableTool
    {
        return $this->tool(
            'get_client_summary',
            'For a named client: outstanding balance, total paid, invoice count, and their most recent '
                .'invoices. Call this for "how much does X owe?" or "show me X\'s account".',
            ['name' => ['type' => 'string', 'description' => 'Client name (or close match).', 'required' => true]],
            function (array $in) use ($orgId) {
                $name = trim((string) ($in['name'] ?? ''));
                if ($name === '') {
                    return $this->json(['error' => 'name is required']);
                }
                $client = DB::table('clients')->where('org_id', $orgId)
                    ->where('name', 'like', "%{$name}%")->orderBy('name')->first(['id', 'name', 'email', 'phone']);
                if (! $client) {
                    return $this->json(['found' => false]);
                }
                $base = DB::table('invoices')->where('org_id', $orgId)->where('client_id', $client->id);

                return $this->json([
                    'found' => true,
                    'client' => $client,
                    'outstanding_balance' => (float) (clone $base)->whereIn('status', ['unpaid', 'overdue'])->sum('grand_total'),
                    'total_paid' => (float) (clone $base)->where('status', 'paid')->sum('grand_total'),
                    'invoice_count' => (clone $base)->count(),
                    'recent_invoices' => (clone $base)->orderByDesc('id')->limit(5)
                        ->get(['invoice_number', 'status', 'grand_total', 'due_date']),
                ]);
            },
        );
    }

    // ─── Inventory ─────────────────────────────────────────────────────────

    private function searchInventory(int $orgId): BetaRunnableTool
    {
        return $this->tool(
            'search_inventory',
            'Search inventory items (products/services) by name, SKU, or category. Call this when the user '
                .'references a product or asks what stock they have.',
            ['query' => ['type' => 'string', 'description' => 'Name, SKU, or category fragment.', 'required' => true]],
            function (array $in) use ($orgId) {
                $q = trim((string) ($in['query'] ?? ''));
                if ($q === '') {
                    return $this->json(['error' => 'query is required']);
                }
                $rows = DB::table('inventory')->where('org_id', $orgId)
                    ->where(fn ($w) => $w->where('name', 'like', "%{$q}%")
                        ->orWhere('sku', 'like', "%{$q}%")->orWhere('category', 'like', "%{$q}%"))
                    ->orderBy('name')->limit(25)
                    ->get(['sku', 'name', 'category', 'unit', 'catalog_price', 'qty_on_hand']);

                return $this->json(['count' => $rows->count(), 'items' => $rows]);
            },
        );
    }

    private function inventoryItem(int $orgId): BetaRunnableTool
    {
        return $this->tool(
            'get_inventory_item',
            'Details for one inventory item by SKU or exact name: price, stock on hand, thresholds, and '
                .'recent stock movements. Call this for "stock level of X" or "history of X".',
            ['identifier' => ['type' => 'string', 'description' => 'SKU or item name.', 'required' => true]],
            function (array $in) use ($orgId) {
                $id = trim((string) ($in['identifier'] ?? ''));
                if ($id === '') {
                    return $this->json(['error' => 'identifier is required']);
                }
                $item = DB::table('inventory')->where('org_id', $orgId)
                    ->where(fn ($w) => $w->where('sku', $id)->orWhere('name', $id))
                    ->first(['id', 'sku', 'name', 'category', 'unit', 'catalog_price', 'qty_on_hand', 'reorder_level', 'low_stock_threshold']);
                if (! $item) {
                    return $this->json(['found' => false]);
                }
                $movements = DB::table('inventory_movements')->where('org_id', $orgId)
                    ->where('inventory_id', $item->id)->orderByDesc('id')->limit(10)
                    ->get(['quantity_changed', 'quantity_after', 'reason', 'reference_type', 'created_at']);

                return $this->json(['found' => true, 'item' => $item, 'recent_movements' => $movements]);
            },
        );
    }

    private function lowStockItems(int $orgId): BetaRunnableTool
    {
        return $this->tool(
            'list_low_stock_items',
            'List inventory items at or below their low-stock threshold (and which are out of stock). Call '
                .'this for questions about low stock, restocking, or running out.',
            [],
            function () use ($orgId) {
                $rows = DB::table('inventory')->where('org_id', $orgId)
                    ->whereColumn('qty_on_hand', '<=', 'low_stock_threshold')
                    ->orderBy('qty_on_hand')->limit(50)
                    ->get(['sku', 'name', 'qty_on_hand', 'low_stock_threshold', 'unit']);

                return $this->json(['count' => $rows->count(), 'items' => $rows]);
            },
        );
    }

    // ─── Payments & team ─────────────────────────────────────────────────────

    private function recentPayments(int $orgId): BetaRunnableTool
    {
        return $this->tool(
            'list_recent_payments',
            'List the organization\'s recent subscription/billing payments (to GoSevia), with amount, '
                .'status, method, and date. Call this for "my payment history" or "did my payment go through".',
            ['limit' => ['type' => 'integer', 'description' => 'Max rows (default 10, max 50).']],
            function (array $in) use ($orgId) {
                $limit = max(1, min(50, (int) ($in['limit'] ?? 10)));
                $rows = DB::table('payments')->where('org_id', $orgId)
                    ->orderByDesc('created_at')->limit($limit)
                    ->get(['plan', 'amount', 'currency', 'status', 'type', 'payment_method', 'paid_at', 'period_end', 'created_at']);

                return $this->json(['count' => $rows->count(), 'payments' => $rows]);
            },
        );
    }

    private function teamMembers(int $orgId): BetaRunnableTool
    {
        return $this->tool(
            'list_team_members',
            'List the users on the organization\'s account with their roles and status. Call this for '
                .'"who is on my team" or "list my users".',
            [],
            function () use ($orgId) {
                $rows = DB::table('users')->where('org_id', $orgId)
                    ->orderBy('created_at')->get(['name', 'email', 'role', 'status']);

                return $this->json(['count' => $rows->count(), 'members' => $rows]);
            },
        );
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    /**
     * Build a BetaRunnableTool from a name, description, property schema, and a
     * closure. `$properties` is the JSON-schema properties map; pass [] for none.
     */
    private function tool(string $name, string $description, array $properties, \Closure $run): BetaRunnableTool
    {
        $required = [];
        foreach ($properties as $key => $spec) {
            // Treat a property as required only if explicitly flagged.
            if (! empty($spec['required'])) {
                $required[] = $key;
                unset($properties[$key]['required']);
            }
        }

        $schema = [
            'type' => 'object',
            'properties' => $properties ? $properties : (object) [],
        ];
        if ($required) {
            $schema['required'] = $required;
        }

        return new BetaRunnableTool(
            definition: [
                'name' => $name,
                'description' => $description,
                'input_schema' => $schema,
            ],
            run: fn (array $input): string => $run($input),
        );
    }

    private function json(mixed $data): string
    {
        return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
    }
}
