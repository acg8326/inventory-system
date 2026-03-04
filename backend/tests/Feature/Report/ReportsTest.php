<?php

namespace Tests\Feature\Report;

use App\Models\Inventory;
use App\Models\Org;
use App\Models\OrgSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Org $org;
    private string $token;
    private int $clientId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->org = Org::create([
            'name' => 'Test Org',
            'plan' => 'basic',
            'subscription_status' => 'trial',
            'trial_ends_at' => now()->addDays(14),
        ]);

        OrgSetting::create([
            'org_id' => $this->org->id,
            'business_type' => 'mixed',
            'invoices_enabled' => true,
            'customer_reports_enabled' => true,
            'invoice_customization_enabled' => true,
            'default_pricing_mode' => 'flex',
        ]);

        $this->user = User::factory()->create([
            'org_id' => $this->org->id,
        ]);

        $this->token = $this->user->createToken('test')->plainTextToken;

        // Seed a client
        $this->clientId = DB::table('clients')->insertGetId([
            'org_id' => $this->org->id,
            'name' => 'Report Client',
            'email' => 'report-client@test.com',
            'phone' => '555-0100',
            'notes' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function authHeader(): array
    {
        return ['Authorization' => "Bearer {$this->token}"];
    }

    /**
     * Helper to seed a finalized invoice with lines.
     */
    private function seedInvoice(float $grandTotal, string $status = 'final', ?string $createdAt = null): int
    {
        $invoiceId = DB::table('invoices')->insertGetId([
            'org_id' => $this->org->id,
            'client_id' => $this->clientId,
            'status' => $status,
            'invoice_number' => 'INV-' . uniqid(),
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'subtotal' => $grandTotal,
            'discount_total' => 0,
            'tax_total' => 0,
            'grand_total' => $grandTotal,
            'created_at' => $createdAt ?? now(),
            'updated_at' => $createdAt ?? now(),
        ]);

        return $invoiceId;
    }

    /**
     * Helper to seed an inventory item.
     */
    private function seedInventory(string $name, int $qtyOnHand, int $reorderLevel, float $catalogPrice = 100.00): Inventory
    {
        return Inventory::create([
            'org_id' => $this->org->id,
            'name' => $name,
            'sku' => 'SKU-' . strtoupper(substr(md5($name), 0, 6)),
            'category' => 'General',
            'unit' => 'pcs',
            'catalog_price' => $catalogPrice,
            'qty_on_hand' => $qtyOnHand,
            'reorder_level' => $reorderLevel,
        ]);
    }

    // ─── SALES SUMMARY ──────────────────────────────────────────────

    public function test_sales_summary_returns_daily_totals(): void
    {
        $this->seedInvoice(500.00, 'final');
        $this->seedInvoice(750.00, 'paid');

        $response = $this->getJson('/api/reports/sales-summary', $this->authHeader());

        $response->assertOk();
        $data = $response->json();
        $this->assertIsArray($data);
        $this->assertNotEmpty($data);
        // Today's total should be 1250
        $this->assertEquals(1250.00, (float) $data[0]['total']);
    }

    public function test_sales_summary_respects_days_parameter(): void
    {
        // Invoice from 60 days ago
        $this->seedInvoice(500.00, 'final', now()->subDays(60)->toDateTimeString());
        // Invoice from today
        $this->seedInvoice(300.00, 'final');

        // Default 30 days — should only include today's
        $response = $this->getJson('/api/reports/sales-summary', $this->authHeader());
        $response->assertOk();
        $data = $response->json();
        $this->assertCount(1, $data);

        // 90 days — should include both
        $response = $this->getJson('/api/reports/sales-summary?days=90', $this->authHeader());
        $response->assertOk();
        $data = $response->json();
        $this->assertCount(2, $data);
    }

    public function test_sales_summary_excludes_draft_invoices(): void
    {
        $this->seedInvoice(500.00, 'draft');
        $this->seedInvoice(300.00, 'final');

        $response = $this->getJson('/api/reports/sales-summary', $this->authHeader());

        $response->assertOk();
        $data = $response->json();
        // Only the finalized invoice should appear
        $this->assertCount(1, $data);
        $this->assertEquals(300.00, (float) $data[0]['total']);
    }

    public function test_sales_summary_is_org_scoped(): void
    {
        // Invoice for this org
        $this->seedInvoice(500.00, 'final');

        // Invoice for another org
        $otherOrg = Org::create(['name' => 'Other Org', 'plan' => 'basic', 'subscription_status' => 'trial', 'trial_ends_at' => now()->addDays(14)]);
        $otherClient = DB::table('clients')->insertGetId([
            'org_id' => $otherOrg->id, 'name' => 'Other Client', 'email' => 'other@test.com',
            'phone' => null, 'notes' => null, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('invoices')->insert([
            'org_id' => $otherOrg->id, 'client_id' => $otherClient, 'status' => 'final',
            'invoice_number' => 'INV-OTHER', 'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(), 'subtotal' => 9999,
            'discount_total' => 0, 'tax_total' => 0, 'grand_total' => 9999,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->getJson('/api/reports/sales-summary', $this->authHeader());
        $response->assertOk();
        $data = $response->json();
        $this->assertCount(1, $data);
        $this->assertEquals(500.00, (float) $data[0]['total']);
    }

    public function test_sales_summary_requires_auth(): void
    {
        $this->getJson('/api/reports/sales-summary')->assertUnauthorized();
    }

    // ─── INVENTORY STATUS ────────────────────────────────────────────

    public function test_inventory_status_returns_all_products(): void
    {
        $this->seedInventory('Alpha Widget', 50, 10, 25.00);
        $this->seedInventory('Beta Widget', 5, 15, 50.00);

        $response = $this->getJson('/api/reports/inventory-status', $this->authHeader());

        $response->assertOk();
        $data = $response->json();
        $this->assertCount(2, $data);
        // Alphabetical order
        $this->assertEquals('Alpha Widget', $data[0]['name']);
        $this->assertEquals('Beta Widget', $data[1]['name']);
    }

    public function test_inventory_status_is_org_scoped(): void
    {
        $this->seedInventory('My Product', 10, 5);

        $otherOrg = Org::create(['name' => 'Other Org', 'plan' => 'basic', 'subscription_status' => 'trial', 'trial_ends_at' => now()->addDays(14)]);
        Inventory::create([
            'org_id' => $otherOrg->id, 'name' => 'Other Product', 'sku' => 'SKU-OTH',
            'category' => 'Other', 'unit' => 'pcs', 'catalog_price' => 10,
            'qty_on_hand' => 100, 'reorder_level' => 5,
        ]);

        $response = $this->getJson('/api/reports/inventory-status', $this->authHeader());
        $response->assertOk();
        $data = $response->json();
        $this->assertCount(1, $data);
        $this->assertEquals('My Product', $data[0]['name']);
    }

    public function test_inventory_status_requires_auth(): void
    {
        $this->getJson('/api/reports/inventory-status')->assertUnauthorized();
    }

    // ─── TOP PRODUCTS ────────────────────────────────────────────────

    public function test_products_top_returns_ranked_products(): void
    {
        $product1 = $this->seedInventory('Expensive Item', 100, 10, 200.00);
        $product2 = $this->seedInventory('Cheap Item', 100, 10, 20.00);

        $invoiceId = $this->seedInvoice(0, 'final');

        // Product1: 5 units × $200 = $1000
        DB::table('invoice_lines')->insert([
            'invoice_id' => $invoiceId, 'product_id' => $product1->id,
            'qty' => 5, 'catalog_price' => 200, 'final_price' => 200,
            'tax_rate' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);
        // Product2: 10 units × $20 = $200
        DB::table('invoice_lines')->insert([
            'invoice_id' => $invoiceId, 'product_id' => $product2->id,
            'qty' => 10, 'catalog_price' => 20, 'final_price' => 20,
            'tax_rate' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->getJson('/api/reports/products-top', $this->authHeader());

        $response->assertOk();
        $data = $response->json();
        $this->assertCount(2, $data);
        // Expensive Item should be ranked #1 (higher revenue)
        $this->assertEquals(1, $data[0]['rank']);
        $this->assertEquals('Expensive Item', $data[0]['product_name']);
        $this->assertEquals(1000.00, $data[0]['total_revenue']);
        $this->assertEquals(2, $data[1]['rank']);
    }

    public function test_products_top_respects_limit_parameter(): void
    {
        $product = $this->seedInventory('Widget', 100, 10, 50.00);
        $invoiceId = $this->seedInvoice(0, 'final');
        DB::table('invoice_lines')->insert([
            'invoice_id' => $invoiceId, 'product_id' => $product->id,
            'qty' => 1, 'catalog_price' => 50, 'final_price' => 50,
            'tax_rate' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->getJson('/api/reports/products-top?limit=1', $this->authHeader());

        $response->assertOk();
        $data = $response->json();
        $this->assertCount(1, $data);
    }

    public function test_products_top_requires_auth(): void
    {
        $this->getJson('/api/reports/products-top')->assertUnauthorized();
    }

    // ─── CUSTOMERS INSIGHTS ─────────────────────────────────────────

    public function test_customers_insights_returns_customer_data(): void
    {
        // Create a second client with an invoice
        $clientId2 = DB::table('clients')->insertGetId([
            'org_id' => $this->org->id, 'name' => 'VIP Client', 'email' => 'vip@test.com',
            'phone' => '555-0200', 'notes' => null, 'created_at' => now(), 'updated_at' => now(),
        ]);

        // Create invoices for client2
        DB::table('invoices')->insert([
            'org_id' => $this->org->id, 'client_id' => $clientId2, 'status' => 'paid',
            'invoice_number' => 'INV-VIP-1', 'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(), 'subtotal' => 60000,
            'discount_total' => 0, 'tax_total' => 0, 'grand_total' => 60000,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->getJson('/api/reports/customers-insights', $this->authHeader());

        $response->assertOk();
        $data = $response->json();
        $this->assertNotEmpty($data);
        // VIP Client should be first (highest spend)
        $this->assertEquals('VIP Client', $data[0]['client_name']);
        $this->assertEquals(60000.00, $data[0]['total_spent']);
        $this->assertEquals('vip', $data[0]['customer_segment']);
    }

    public function test_customers_insights_segment_classification(): void
    {
        // New customer with no invoices → "new" segment
        $response = $this->getJson('/api/reports/customers-insights', $this->authHeader());

        $response->assertOk();
        $data = $response->json();
        $this->assertNotEmpty($data);
        // Client with no invoices
        $this->assertEquals('new', $data[0]['customer_segment']);
        $this->assertEquals('no_orders', $data[0]['status']);
    }

    public function test_customers_insights_blocked_when_module_disabled(): void
    {
        // Disable customer reports
        OrgSetting::where('org_id', $this->org->id)->update([
            'customer_reports_enabled' => false,
        ]);

        $response = $this->getJson('/api/reports/customers-insights', $this->authHeader());

        $response->assertStatus(403);
        $response->assertJson(['error' => 'module_disabled', 'module' => 'customer_reports']);
    }

    public function test_customers_insights_requires_auth(): void
    {
        $this->getJson('/api/reports/customers-insights')->assertUnauthorized();
    }

    // ─── TOP SALES ───────────────────────────────────────────────────

    public function test_top_sales_returns_ranked_invoices(): void
    {
        $this->seedInvoice(500.00, 'final');
        $this->seedInvoice(1500.00, 'paid');
        $this->seedInvoice(200.00, 'final');

        $response = $this->getJson('/api/reports/top-sales', $this->authHeader());

        $response->assertOk();
        $data = $response->json();
        $this->assertCount(3, $data);
        // Highest value first
        $this->assertEquals(1, $data[0]['rank']);
        $this->assertEquals(1500.00, $data[0]['grand_total']);
        $this->assertEquals(2, $data[1]['rank']);
        $this->assertEquals(500.00, $data[1]['grand_total']);
    }

    public function test_top_sales_excludes_drafts(): void
    {
        $this->seedInvoice(5000.00, 'draft');
        $this->seedInvoice(100.00, 'final');

        $response = $this->getJson('/api/reports/top-sales', $this->authHeader());

        $response->assertOk();
        $data = $response->json();
        $this->assertCount(1, $data);
        $this->assertEquals(100.00, $data[0]['grand_total']);
    }

    public function test_top_sales_respects_limit(): void
    {
        $this->seedInvoice(100.00, 'final');
        $this->seedInvoice(200.00, 'final');
        $this->seedInvoice(300.00, 'final');

        $response = $this->getJson('/api/reports/top-sales?limit=2', $this->authHeader());

        $response->assertOk();
        $data = $response->json();
        $this->assertCount(2, $data);
    }

    public function test_top_sales_requires_auth(): void
    {
        $this->getJson('/api/reports/top-sales')->assertUnauthorized();
    }

    // ─── TOP CLIENTS ─────────────────────────────────────────────────

    public function test_top_clients_returns_ranked_clients(): void
    {
        // Create a second client with higher revenue
        $clientId2 = DB::table('clients')->insertGetId([
            'org_id' => $this->org->id, 'name' => 'Big Spender', 'email' => 'big@test.com',
            'phone' => null, 'notes' => null, 'created_at' => now(), 'updated_at' => now(),
        ]);

        // Report Client: $200 invoice
        $this->seedInvoice(200.00, 'paid');

        // Big Spender: $2000 invoice
        DB::table('invoices')->insert([
            'org_id' => $this->org->id, 'client_id' => $clientId2, 'status' => 'paid',
            'invoice_number' => 'INV-BIG', 'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(), 'subtotal' => 2000,
            'discount_total' => 0, 'tax_total' => 0, 'grand_total' => 2000,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->getJson('/api/reports/top-clients', $this->authHeader());

        $response->assertOk();
        $data = $response->json();
        $this->assertCount(2, $data);
        $this->assertEquals(1, $data[0]['rank']);
        $this->assertEquals('Big Spender', $data[0]['client_name']);
        $this->assertEquals(2000.00, $data[0]['total_revenue']);
    }

    public function test_top_clients_excludes_zero_revenue(): void
    {
        // Client with no invoices should not appear
        $response = $this->getJson('/api/reports/top-clients', $this->authHeader());

        $response->assertOk();
        $data = $response->json();
        $this->assertEmpty($data);
    }

    public function test_top_clients_requires_auth(): void
    {
        $this->getJson('/api/reports/top-clients')->assertUnauthorized();
    }

    // ─── LOW STOCK ALERT ─────────────────────────────────────────────

    public function test_low_stock_alert_returns_items_below_reorder(): void
    {
        $this->seedInventory('Healthy Stock', 50, 10);    // Above reorder — excluded
        $this->seedInventory('Low Stock', 5, 15);          // Below reorder — included
        $this->seedInventory('Out of Stock', 0, 10);       // At zero — included

        $response = $this->getJson('/api/reports/low-stock-alert', $this->authHeader());

        $response->assertOk();
        $data = $response->json();
        $this->assertCount(2, $data);
        // Sorted by qty_on_hand ascending (most critical first)
        $this->assertEquals('Out of Stock', $data[0]['name']);
        $this->assertEquals('Low Stock', $data[1]['name']);
    }

    public function test_low_stock_alert_urgency_levels(): void
    {
        $this->seedInventory('Critical', 0, 10);      // qty=0 → critical
        $this->seedInventory('High', 3, 10);           // qty ≤ 50% reorder → high
        $this->seedInventory('Medium', 8, 10);         // qty ≤ reorder but > 50% → medium

        $response = $this->getJson('/api/reports/low-stock-alert', $this->authHeader());

        $response->assertOk();
        $data = $response->json();
        $this->assertCount(3, $data);

        // Find each by name and check urgency
        $byName = collect($data)->keyBy('name');
        $this->assertEquals('critical', $byName['Critical']['urgency']);
        $this->assertEquals('high', $byName['High']['urgency']);
        $this->assertEquals('medium', $byName['Medium']['urgency']);
    }

    public function test_low_stock_alert_calculates_shortage(): void
    {
        $this->seedInventory('Short Item', 3, 15);

        $response = $this->getJson('/api/reports/low-stock-alert', $this->authHeader());

        $response->assertOk();
        $data = $response->json();
        $this->assertCount(1, $data);
        $this->assertEquals(12, $data[0]['shortage']); // 15 - 3 = 12
    }

    public function test_low_stock_alert_empty_when_all_healthy(): void
    {
        $this->seedInventory('Healthy', 50, 10);

        $response = $this->getJson('/api/reports/low-stock-alert', $this->authHeader());

        $response->assertOk();
        $data = $response->json();
        $this->assertEmpty($data);
    }

    public function test_low_stock_alert_requires_auth(): void
    {
        $this->getJson('/api/reports/low-stock-alert')->assertUnauthorized();
    }

    // ─── EXPIRED SUBSCRIPTION ────────────────────────────────────────

    public function test_reports_read_still_allowed_when_subscription_expired(): void
    {
        // Expire the trial
        $this->org->update([
            'subscription_status' => 'trial',
            'trial_ends_at' => now()->subDay(),
        ]);

        // GET (read-only) requests to reports are still allowed even when expired
        // CheckSubscription only blocks POST/PUT/PATCH/DELETE on restricted routes
        $response = $this->getJson('/api/reports/sales-summary', $this->authHeader());

        $response->assertOk();
    }
}
