<?php

namespace Tests\Feature\Invoice;

use App\Models\Inventory;
use App\Models\Org;
use App\Models\OrgSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InvoiceCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Org $org;
    private string $token;
    private int $clientId;
    private Inventory $product;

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
            'business_type' => 'product',
            'invoices_enabled' => true,
            'default_pricing_mode' => 'flex',
            'invoice_customization_enabled' => true,
        ]);

        $this->user = User::factory()->create([
            'org_id' => $this->org->id,
        ]);

        $this->token = $this->user->createToken('test')->plainTextToken;

        // Seed a client
        $this->clientId = DB::table('clients')->insertGetId([
            'org_id' => $this->org->id,
            'name' => 'Test Client',
            'email' => 'client@test.com',
            'phone' => null,
            'notes' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Seed an inventory product
        $this->product = Inventory::create([
            'org_id' => $this->org->id,
            'name' => 'Widget',
            'sku' => 'WDG-001',
            'category' => 'Parts',
            'unit' => 'pcs',
            'catalog_price' => 50.00,
            'qty_on_hand' => 100,
            'reorder_level' => 10,
        ]);
    }

    private function authHeader(): array
    {
        return ['Authorization' => "Bearer {$this->token}"];
    }

    private function validInvoicePayload(array $overrides = []): array
    {
        return array_merge([
            'client_id' => $this->clientId,
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'terms' => 'net_30',
            'lines' => [
                [
                    'product_id' => $this->product->id,
                    'qty' => 2,
                    'catalog_price' => 50.00,
                    'final_price' => 50.00,
                    'tax_rate' => 0,
                ],
            ],
        ], $overrides);
    }

    private function createDraftInvoice(): int
    {
        $response = $this->postJson('/api/invoices', $this->validInvoicePayload(), $this->authHeader());
        return $response->json('id');
    }

    // ─── INDEX ────────────────────────────────────────────────────────

    public function test_list_invoices_returns_org_scoped_results(): void
    {
        $this->createDraftInvoice();

        $response = $this->getJson('/api/invoices', $this->authHeader());

        $response->assertOk();
        $this->assertGreaterThanOrEqual(1, count($response->json()));
    }

    public function test_list_invoices_requires_authentication(): void
    {
        $this->getJson('/api/invoices')->assertUnauthorized();
    }

    // ─── STORE ────────────────────────────────────────────────────────

    public function test_create_invoice_with_valid_data(): void
    {
        $response = $this->postJson('/api/invoices', $this->validInvoicePayload(), $this->authHeader());

        $response->assertCreated()
            ->assertJsonStructure(['id', 'totals']);

        $invoiceId = $response->json('id');

        // Verify invoice in database
        $this->assertDatabaseHas('invoices', [
            'id' => $invoiceId,
            'org_id' => $this->org->id,
            'client_id' => $this->clientId,
            'status' => 'draft',
        ]);

        // Verify line items created
        $this->assertDatabaseHas('invoice_lines', [
            'invoice_id' => $invoiceId,
            'product_id' => $this->product->id,
            'qty' => 2,
        ]);
    }

    public function test_create_invoice_calculates_totals(): void
    {
        $response = $this->postJson('/api/invoices', $this->validInvoicePayload([
            'lines' => [
                [
                    'product_id' => $this->product->id,
                    'qty' => 3,
                    'catalog_price' => 50.00,
                    'final_price' => 50.00,
                    'tax_rate' => 10,
                ],
            ],
        ]), $this->authHeader());

        $response->assertCreated();
        $totals = $response->json('totals');

        // 3 × 50 = 150 subtotal, 10% tax = 15, total = 165
        $this->assertEquals(150, $totals['subtotal']);
        $this->assertEquals(15, $totals['tax_total']);
        $this->assertEquals(165, $totals['grand_total']);
    }

    public function test_create_invoice_requires_lines(): void
    {
        $response = $this->postJson('/api/invoices', [
            'client_id' => $this->clientId,
        ], $this->authHeader());

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('lines');
    }

    public function test_create_invoice_requires_client_id(): void
    {
        $response = $this->postJson('/api/invoices', [
            'lines' => [
                [
                    'product_id' => $this->product->id,
                    'qty' => 1,
                    'catalog_price' => 50,
                    'final_price' => 50,
                ],
            ],
        ], $this->authHeader());

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('client_id');
    }

    public function test_create_invoice_is_always_draft(): void
    {
        $response = $this->postJson('/api/invoices', $this->validInvoicePayload(), $this->authHeader());

        $response->assertCreated();
        $this->assertDatabaseHas('invoices', [
            'id' => $response->json('id'),
            'status' => 'draft',
        ]);
    }

    public function test_create_invoice_generates_invoice_number(): void
    {
        $invoiceId = $this->createDraftInvoice();

        $invoice = DB::table('invoices')->where('id', $invoiceId)->first();
        $this->assertNotNull($invoice->invoice_number);
        $this->assertStringStartsWith('INV-', $invoice->invoice_number);
    }

    // ─── SHOW ─────────────────────────────────────────────────────────

    public function test_show_invoice_with_lines(): void
    {
        $invoiceId = $this->createDraftInvoice();

        $response = $this->getJson("/api/invoices/{$invoiceId}", $this->authHeader());

        $response->assertOk()
            ->assertJsonStructure(['id', 'status', 'lines']);

        $this->assertCount(1, $response->json('lines'));
    }

    public function test_show_nonexistent_invoice(): void
    {
        $this->getJson('/api/invoices/9999', $this->authHeader())
            ->assertNotFound();
    }

    // ─── UPDATE ───────────────────────────────────────────────────────

    public function test_update_draft_invoice_lines(): void
    {
        $invoiceId = $this->createDraftInvoice();

        // Create a second product
        $product2 = Inventory::create([
            'org_id' => $this->org->id,
            'name' => 'Gadget',
            'sku' => 'GDG-001',
            'catalog_price' => 30.00,
            'qty_on_hand' => 50,
            'reorder_level' => 5,
        ]);

        $response = $this->putJson("/api/invoices/{$invoiceId}", [
            'lines' => [
                [
                    'product_id' => $product2->id,
                    'qty' => 5,
                    'catalog_price' => 30.00,
                    'final_price' => 30.00,
                    'tax_rate' => 0,
                ],
            ],
        ], $this->authHeader());

        $response->assertOk();

        // Old lines should be replaced
        $this->assertDatabaseMissing('invoice_lines', [
            'invoice_id' => $invoiceId,
            'product_id' => $this->product->id,
        ]);
        $this->assertDatabaseHas('invoice_lines', [
            'invoice_id' => $invoiceId,
            'product_id' => $product2->id,
            'qty' => 5,
        ]);
    }

    public function test_cannot_edit_finalized_invoice(): void
    {
        $invoiceId = $this->createDraftInvoice();

        // Finalize it
        $this->postJson("/api/invoices/{$invoiceId}/finalize", [], $this->authHeader());

        // Try to edit
        $response = $this->putJson("/api/invoices/{$invoiceId}", [
            'lines' => [
                [
                    'product_id' => $this->product->id,
                    'qty' => 10,
                    'catalog_price' => 50,
                    'final_price' => 50,
                ],
            ],
        ], $this->authHeader());

        $response->assertStatus(422)
            ->assertJsonFragment(['error' => 'Only draft invoices can be edited']);
    }

    // ─── DESTROY ──────────────────────────────────────────────────────

    public function test_delete_invoice(): void
    {
        $invoiceId = $this->createDraftInvoice();

        $response = $this->deleteJson("/api/invoices/{$invoiceId}", [], $this->authHeader());

        $response->assertOk()
            ->assertJsonFragment(['deleted' => true]);

        $this->assertDatabaseMissing('invoices', ['id' => $invoiceId]);
    }

    public function test_delete_nonexistent_invoice(): void
    {
        $this->deleteJson('/api/invoices/9999', [], $this->authHeader())
            ->assertNotFound();
    }

    // ─── FINALIZE ─────────────────────────────────────────────────────

    public function test_finalize_draft_invoice(): void
    {
        $invoiceId = $this->createDraftInvoice();

        $response = $this->postJson("/api/invoices/{$invoiceId}/finalize", [], $this->authHeader());

        $response->assertOk()
            ->assertJsonPath('status', 'final')
            ->assertJsonPath('inventory_updated', true);

        $this->assertDatabaseHas('invoices', [
            'id' => $invoiceId,
            'status' => 'final',
        ]);
    }

    public function test_finalize_deducts_inventory(): void
    {
        $invoiceId = $this->createDraftInvoice(); // 2 qty of product (100 in stock)

        $this->postJson("/api/invoices/{$invoiceId}/finalize", [], $this->authHeader())
            ->assertOk();

        // Stock should be 100 - 2 = 98
        $this->product->refresh();
        $this->assertEquals(98, $this->product->qty_on_hand);

        // Should have a movement record
        $this->assertDatabaseHas('inventory_movements', [
            'inventory_id' => $this->product->id,
            'reference_type' => 'invoice',
            'reference_id' => $invoiceId,
        ]);
    }

    public function test_cannot_finalize_already_final_invoice(): void
    {
        $invoiceId = $this->createDraftInvoice();
        $this->postJson("/api/invoices/{$invoiceId}/finalize", [], $this->authHeader());

        // Try to finalize again
        $response = $this->postJson("/api/invoices/{$invoiceId}/finalize", [], $this->authHeader());

        $response->assertStatus(422)
            ->assertJsonFragment(['error' => 'Only draft invoices can be finalized']);
    }

    public function test_finalize_nonexistent_invoice(): void
    {
        $this->postJson('/api/invoices/9999/finalize', [], $this->authHeader())
            ->assertNotFound();
    }

    // ─── MARK PAID ────────────────────────────────────────────────────

    public function test_mark_finalized_invoice_as_paid(): void
    {
        $invoiceId = $this->createDraftInvoice();
        $this->postJson("/api/invoices/{$invoiceId}/finalize", [], $this->authHeader());

        $response = $this->postJson("/api/invoices/{$invoiceId}/mark-paid", [], $this->authHeader());

        $response->assertOk()
            ->assertJsonPath('status', 'paid');

        $this->assertDatabaseHas('invoices', [
            'id' => $invoiceId,
            'status' => 'paid',
        ]);
    }

    public function test_cannot_mark_draft_as_paid(): void
    {
        $invoiceId = $this->createDraftInvoice();

        $response = $this->postJson("/api/invoices/{$invoiceId}/mark-paid", [], $this->authHeader());

        $response->assertStatus(422)
            ->assertJsonFragment(['error' => 'Only finalized invoices can be marked as paid']);
    }

    // ─── STATUS FLOW ──────────────────────────────────────────────────

    public function test_full_invoice_lifecycle_draft_to_final_to_paid(): void
    {
        // 1. Create (draft)
        $invoiceId = $this->createDraftInvoice();
        $this->assertDatabaseHas('invoices', ['id' => $invoiceId, 'status' => 'draft']);

        // 2. Finalize
        $this->postJson("/api/invoices/{$invoiceId}/finalize", [], $this->authHeader())
            ->assertOk();
        $this->assertDatabaseHas('invoices', ['id' => $invoiceId, 'status' => 'final']);

        // 3. Mark Paid
        $this->postJson("/api/invoices/{$invoiceId}/mark-paid", [], $this->authHeader())
            ->assertOk();
        $this->assertDatabaseHas('invoices', ['id' => $invoiceId, 'status' => 'paid']);
    }

    // ─── LINE DISCOUNT & TAX ──────────────────────────────────────────

    public function test_create_invoice_with_line_discounts(): void
    {
        $response = $this->postJson('/api/invoices', $this->validInvoicePayload([
            'lines' => [
                [
                    'product_id' => $this->product->id,
                    'qty' => 2,
                    'catalog_price' => 100.00,
                    'final_price' => 100.00,
                    'line_discount_type' => 'percent',
                    'line_discount_value' => 10,
                    'tax_rate' => 5,
                ],
            ],
        ]), $this->authHeader());

        $response->assertCreated();
        $totals = $response->json('totals');

        // 2 × 100 = 200, 10% discount = 20, after = 180, 5% tax = 9, total = 189
        $this->assertEquals(200, $totals['subtotal']);
        $this->assertEquals(20, $totals['discount_total']);
        $this->assertEquals(9, $totals['tax_total']);
        $this->assertEquals(189, $totals['grand_total']);
    }

    public function test_create_invoice_detects_manual_pricing(): void
    {
        $response = $this->postJson('/api/invoices', $this->validInvoicePayload([
            'lines' => [
                [
                    'product_id' => $this->product->id,
                    'qty' => 1,
                    'catalog_price' => 50.00,
                    'final_price' => 40.00, // Different from catalog
                    'tax_rate' => 0,
                ],
            ],
        ]), $this->authHeader());

        $response->assertCreated();
        $this->assertTrue($response->json('totals.has_manual_pricing'));
    }
}
