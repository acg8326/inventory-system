<?php

namespace Tests\Feature\Inventory;

use App\Models\Inventory;
use App\Models\Org;
use App\Models\OrgSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Org $org;
    private string $token;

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
            'default_pricing_mode' => 'flex',
        ]);

        $this->user = User::factory()->create([
            'org_id' => $this->org->id,
        ]);

        $this->token = $this->user->createToken('test')->plainTextToken;
    }

    private function authHeader(): array
    {
        return ['Authorization' => "Bearer {$this->token}"];
    }

    private function createItem(array $overrides = []): Inventory
    {
        return Inventory::create(array_merge([
            'org_id' => $this->org->id,
            'name' => 'Test Product',
            'sku' => 'TP-001',
            'category' => 'General',
            'unit' => 'pcs',
            'catalog_price' => 25.00,
            'qty_on_hand' => 100,
            'reorder_level' => 10,
        ], $overrides));
    }

    // ─── INDEX ────────────────────────────────────────────────────────

    public function test_list_inventory_returns_org_scoped_items(): void
    {
        $this->createItem(['name' => 'Widget A']);
        $this->createItem(['name' => 'Widget B', 'sku' => 'WB-001']);

        // Other org item — should NOT appear
        $otherOrg = Org::create(['name' => 'Other', 'plan' => 'basic', 'subscription_status' => 'trial', 'trial_ends_at' => now()->addDays(14)]);
        Inventory::create([
            'org_id' => $otherOrg->id, 'name' => 'Foreign Item', 'sku' => 'FI', 'catalog_price' => 10, 'qty_on_hand' => 5, 'reorder_level' => 1,
        ]);

        $response = $this->getJson('/api/inventory', $this->authHeader());

        $response->assertOk()
            ->assertJsonPath('success', true);

        $this->assertCount(2, $response->json('data'));
    }

    public function test_list_inventory_requires_authentication(): void
    {
        $this->getJson('/api/inventory')->assertUnauthorized();
    }

    // ─── STORE ────────────────────────────────────────────────────────

    public function test_create_inventory_item(): void
    {
        $response = $this->postJson('/api/inventory', [
            'name' => 'New Product',
            'sku' => 'NP-001',
            'category' => 'Electronics',
            'unit' => 'pcs',
            'catalog_price' => 49.99,
            'qty_on_hand' => 50,
            'reorder_level' => 5,
        ], $this->authHeader());

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'New Product')
            ->assertJsonPath('data.org_id', $this->org->id);

        $this->assertDatabaseHas('inventory', [
            'org_id' => $this->org->id,
            'name' => 'New Product',
            'sku' => 'NP-001',
        ]);
    }

    public function test_create_inventory_requires_name(): void
    {
        $response = $this->postJson('/api/inventory', [
            'catalog_price' => 10,
            'qty_on_hand' => 5,
            'reorder_level' => 1,
        ], $this->authHeader());

        $response->assertUnprocessable();
    }

    public function test_create_inventory_requires_catalog_price(): void
    {
        $response = $this->postJson('/api/inventory', [
            'name' => 'No Price',
            'qty_on_hand' => 5,
            'reorder_level' => 1,
        ], $this->authHeader());

        $response->assertUnprocessable();
    }

    public function test_create_inventory_price_cannot_be_negative(): void
    {
        $response = $this->postJson('/api/inventory', [
            'name' => 'Negative Price',
            'catalog_price' => -10,
            'qty_on_hand' => 5,
            'reorder_level' => 1,
        ], $this->authHeader());

        $response->assertUnprocessable();
    }

    // ─── SHOW ─────────────────────────────────────────────────────────

    public function test_show_inventory_item(): void
    {
        $item = $this->createItem();

        $response = $this->getJson("/api/inventory/{$item->id}", $this->authHeader());

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Test Product');
    }

    public function test_show_nonexistent_item(): void
    {
        $this->getJson('/api/inventory/9999', $this->authHeader())
            ->assertNotFound();
    }

    public function test_cannot_view_another_orgs_item(): void
    {
        $otherOrg = Org::create(['name' => 'Other', 'plan' => 'basic', 'subscription_status' => 'trial', 'trial_ends_at' => now()->addDays(14)]);
        $item = Inventory::create([
            'org_id' => $otherOrg->id, 'name' => 'Foreign', 'sku' => 'F-001', 'catalog_price' => 10, 'qty_on_hand' => 5, 'reorder_level' => 1,
        ]);

        $this->getJson("/api/inventory/{$item->id}", $this->authHeader())
            ->assertNotFound();
    }

    // ─── UPDATE ───────────────────────────────────────────────────────

    public function test_update_inventory_item(): void
    {
        $item = $this->createItem();

        $response = $this->putJson("/api/inventory/{$item->id}", [
            'name' => 'Updated Product',
            'sku' => 'UP-001',
            'catalog_price' => 35.00,
            'qty_on_hand' => 200,
            'reorder_level' => 20,
        ], $this->authHeader());

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Updated Product');

        $this->assertDatabaseHas('inventory', [
            'id' => $item->id,
            'name' => 'Updated Product',
        ]);
    }

    public function test_update_nonexistent_item(): void
    {
        $this->putJson('/api/inventory/9999', [
            'name' => 'Ghost',
            'catalog_price' => 10,
            'qty_on_hand' => 5,
            'reorder_level' => 1,
        ], $this->authHeader())->assertNotFound();
    }

    // ─── DESTROY ──────────────────────────────────────────────────────

    public function test_delete_inventory_item(): void
    {
        $item = $this->createItem();

        $response = $this->deleteJson("/api/inventory/{$item->id}", [], $this->authHeader());

        $response->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('inventory', ['id' => $item->id]);
    }

    public function test_delete_nonexistent_item(): void
    {
        $this->deleteJson('/api/inventory/9999', [], $this->authHeader())
            ->assertNotFound();
    }

    // ─── LOW STOCK ────────────────────────────────────────────────────

    public function test_low_stock_returns_items_below_threshold(): void
    {
        // Low stock item (qty_on_hand <= reorder_level)
        $this->createItem(['name' => 'Low Item', 'sku' => 'LOW', 'qty_on_hand' => 3, 'reorder_level' => 10]);
        // Normal stock item
        $this->createItem(['name' => 'Ok Item', 'sku' => 'OK', 'qty_on_hand' => 50, 'reorder_level' => 10]);

        $response = $this->getJson('/api/inventory/stats/low-stock', $this->authHeader());

        $response->assertOk()
            ->assertJsonPath('success', true);

        $names = collect($response->json('data'))->pluck('name')->all();
        $this->assertContains('Low Item', $names);
        $this->assertNotContains('Ok Item', $names);
    }

    // ─── MOVEMENTS ────────────────────────────────────────────────────

    public function test_get_inventory_movements(): void
    {
        $item = $this->createItem();

        $response = $this->getJson("/api/inventory/{$item->id}/movements", $this->authHeader());

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['movements', 'count']);
    }

    public function test_movements_for_nonexistent_item(): void
    {
        $this->getJson('/api/inventory/9999/movements', $this->authHeader())
            ->assertNotFound();
    }

    // ─── ADJUST STOCK ─────────────────────────────────────────────────

    public function test_adjust_stock_add(): void
    {
        $item = $this->createItem(['qty_on_hand' => 50]);

        $response = $this->postJson("/api/inventory/{$item->id}/adjust-stock", [
            'adjustment_type' => 'add',
            'quantity' => 25,
            'reason' => 'Restock delivery',
        ], $this->authHeader());

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('adjustment.old_stock', 50)
            ->assertJsonPath('adjustment.new_stock', 75);
    }

    public function test_adjust_stock_deduct(): void
    {
        $item = $this->createItem(['qty_on_hand' => 50]);

        $response = $this->postJson("/api/inventory/{$item->id}/adjust-stock", [
            'adjustment_type' => 'deduct',
            'quantity' => 10,
            'reason' => 'Damaged goods',
        ], $this->authHeader());

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('adjustment.old_stock', 50)
            ->assertJsonPath('adjustment.new_stock', 40);
    }

    public function test_adjust_stock_set(): void
    {
        $item = $this->createItem(['qty_on_hand' => 50]);

        $response = $this->postJson("/api/inventory/{$item->id}/adjust-stock", [
            'adjustment_type' => 'set',
            'quantity' => 30,
            'reason' => 'Physical count reconciliation',
        ], $this->authHeader());

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('adjustment.new_stock', 30);
    }

    public function test_adjust_stock_requires_valid_type(): void
    {
        $item = $this->createItem();

        $response = $this->postJson("/api/inventory/{$item->id}/adjust-stock", [
            'adjustment_type' => 'invalid',
            'quantity' => 10,
            'reason' => 'test',
        ], $this->authHeader());

        $response->assertUnprocessable();
    }

    public function test_adjust_stock_requires_reason(): void
    {
        $item = $this->createItem();

        $response = $this->postJson("/api/inventory/{$item->id}/adjust-stock", [
            'adjustment_type' => 'add',
            'quantity' => 10,
        ], $this->authHeader());

        $response->assertUnprocessable();
    }
}
