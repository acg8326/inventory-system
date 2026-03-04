<?php

namespace Tests\Feature\Client;

use App\Models\Client;
use App\Models\Org;
use App\Models\OrgSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ClientCrudTest extends TestCase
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

    // ─── INDEX ────────────────────────────────────────────────────────

    public function test_list_clients_returns_org_scoped_results(): void
    {
        // Create clients for this org
        DB::table('clients')->insert([
            ['org_id' => $this->org->id, 'name' => 'Alice', 'email' => 'alice@test.com', 'phone' => null, 'notes' => null, 'created_at' => now(), 'updated_at' => now()],
            ['org_id' => $this->org->id, 'name' => 'Bob', 'email' => 'bob@test.com', 'phone' => null, 'notes' => null, 'created_at' => now(), 'updated_at' => now()],
        ]);

        // Create client for another org (should NOT appear)
        $otherOrg = Org::create(['name' => 'Other Org', 'plan' => 'basic', 'subscription_status' => 'trial', 'trial_ends_at' => now()->addDays(14)]);
        DB::table('clients')->insert([
            'org_id' => $otherOrg->id, 'name' => 'Charlie', 'email' => 'charlie@test.com', 'phone' => null, 'notes' => null, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->getJson('/api/clients', $this->authHeader());

        $response->assertOk();
        $data = $response->json();
        $this->assertCount(2, $data);
        // Should be ordered by name
        $this->assertEquals('Alice', $data[0]['name']);
        $this->assertEquals('Bob', $data[1]['name']);
    }

    public function test_list_clients_requires_authentication(): void
    {
        $this->getJson('/api/clients')->assertUnauthorized();
    }

    // ─── STORE ────────────────────────────────────────────────────────

    public function test_create_client_with_valid_data(): void
    {
        $response = $this->postJson('/api/clients', [
            'name' => 'New Client',
            'email' => 'new@client.com',
            'phone' => '555-1234',
            'notes' => 'VIP customer',
        ], $this->authHeader());

        $response->assertCreated();
        $this->assertEquals('New Client', $response->json('name'));
        $this->assertEquals($this->org->id, $response->json('org_id'));

        $this->assertDatabaseHas('clients', [
            'org_id' => $this->org->id,
            'name' => 'New Client',
            'email' => 'new@client.com',
        ]);
    }

    public function test_create_client_requires_name(): void
    {
        $response = $this->postJson('/api/clients', [
            'email' => 'test@test.com',
        ], $this->authHeader());

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_create_client_fails_with_duplicate_email_in_org(): void
    {
        DB::table('clients')->insert([
            'org_id' => $this->org->id, 'name' => 'Existing', 'email' => 'dupe@test.com', 'phone' => null, 'notes' => null, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->postJson('/api/clients', [
            'name' => 'Another Client',
            'email' => 'dupe@test.com',
        ], $this->authHeader());

        $response->assertStatus(422)
            ->assertJsonFragment(['error' => 'Email already exists for another client in your organization']);
    }

    public function test_create_client_allows_same_email_in_different_org(): void
    {
        $otherOrg = Org::create(['name' => 'Other Org', 'plan' => 'basic', 'subscription_status' => 'trial', 'trial_ends_at' => now()->addDays(14)]);
        DB::table('clients')->insert([
            'org_id' => $otherOrg->id, 'name' => 'Other Client', 'email' => 'shared@test.com', 'phone' => null, 'notes' => null, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->postJson('/api/clients', [
            'name' => 'My Client',
            'email' => 'shared@test.com',
        ], $this->authHeader());

        $response->assertCreated();
    }

    public function test_create_client_email_is_optional(): void
    {
        $response = $this->postJson('/api/clients', [
            'name' => 'No Email Client',
        ], $this->authHeader());

        $response->assertCreated();
        $this->assertNull($response->json('email'));
    }

    // ─── SHOW ─────────────────────────────────────────────────────────

    public function test_show_client(): void
    {
        $clientId = DB::table('clients')->insertGetId([
            'org_id' => $this->org->id, 'name' => 'Test Client', 'email' => 'test@c.com', 'phone' => null, 'notes' => null, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->getJson("/api/clients/{$clientId}", $this->authHeader());

        $response->assertOk()
            ->assertJsonFragment(['name' => 'Test Client']);
    }

    public function test_show_client_not_found(): void
    {
        $this->getJson('/api/clients/9999', $this->authHeader())
            ->assertNotFound();
    }

    public function test_cannot_view_another_orgs_client(): void
    {
        $otherOrg = Org::create(['name' => 'Other', 'plan' => 'basic', 'subscription_status' => 'trial', 'trial_ends_at' => now()->addDays(14)]);
        $clientId = DB::table('clients')->insertGetId([
            'org_id' => $otherOrg->id, 'name' => 'Other Client', 'email' => null, 'phone' => null, 'notes' => null, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->getJson("/api/clients/{$clientId}", $this->authHeader())
            ->assertNotFound();
    }

    // ─── UPDATE ───────────────────────────────────────────────────────

    public function test_update_client(): void
    {
        $clientId = DB::table('clients')->insertGetId([
            'org_id' => $this->org->id, 'name' => 'Old Name', 'email' => 'old@test.com', 'phone' => null, 'notes' => null, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->putJson("/api/clients/{$clientId}", [
            'name' => 'Updated Name',
            'email' => 'updated@test.com',
        ], $this->authHeader());

        $response->assertOk();
        $this->assertEquals('Updated Name', $response->json('name'));

        $this->assertDatabaseHas('clients', [
            'id' => $clientId,
            'name' => 'Updated Name',
            'email' => 'updated@test.com',
        ]);
    }

    public function test_update_fails_with_duplicate_email(): void
    {
        DB::table('clients')->insert([
            ['org_id' => $this->org->id, 'name' => 'Client A', 'email' => 'taken@test.com', 'phone' => null, 'notes' => null, 'created_at' => now(), 'updated_at' => now()],
        ]);
        $clientBId = DB::table('clients')->insertGetId([
            'org_id' => $this->org->id, 'name' => 'Client B', 'email' => 'b@test.com', 'phone' => null, 'notes' => null, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->putJson("/api/clients/{$clientBId}", [
            'email' => 'taken@test.com',
        ], $this->authHeader());

        $response->assertStatus(422)
            ->assertJsonFragment(['error' => 'Email already exists for another client in your organization']);
    }

    public function test_cannot_update_another_orgs_client(): void
    {
        $otherOrg = Org::create(['name' => 'Other', 'plan' => 'basic', 'subscription_status' => 'trial', 'trial_ends_at' => now()->addDays(14)]);
        $clientId = DB::table('clients')->insertGetId([
            'org_id' => $otherOrg->id, 'name' => 'Foreign', 'email' => null, 'phone' => null, 'notes' => null, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->putJson("/api/clients/{$clientId}", ['name' => 'Hacked'], $this->authHeader())
            ->assertNotFound();
    }

    // ─── DESTROY ──────────────────────────────────────────────────────

    public function test_delete_client(): void
    {
        $clientId = DB::table('clients')->insertGetId([
            'org_id' => $this->org->id, 'name' => 'Delete Me', 'email' => null, 'phone' => null, 'notes' => null, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->deleteJson("/api/clients/{$clientId}", [], $this->authHeader());

        $response->assertOk()
            ->assertJsonFragment(['deleted' => true]);

        $this->assertDatabaseMissing('clients', ['id' => $clientId]);
    }

    public function test_cannot_delete_client_with_invoices(): void
    {
        $clientId = DB::table('clients')->insertGetId([
            'org_id' => $this->org->id, 'name' => 'Has Invoices', 'email' => null, 'phone' => null, 'notes' => null, 'created_at' => now(), 'updated_at' => now(),
        ]);

        // Create an invoice for this client
        DB::table('invoices')->insert([
            'org_id' => $this->org->id,
            'client_id' => $clientId,
            'status' => 'draft',
            'subtotal' => 100,
            'discount_total' => 0,
            'tax_total' => 0,
            'grand_total' => 100,
            'has_manual_pricing' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->deleteJson("/api/clients/{$clientId}", [], $this->authHeader());

        $response->assertStatus(422)
            ->assertJsonFragment(['error' => 'Cannot delete client with existing invoices']);

        // Client should still exist
        $this->assertDatabaseHas('clients', ['id' => $clientId]);
    }

    public function test_cannot_delete_another_orgs_client(): void
    {
        $otherOrg = Org::create(['name' => 'Other', 'plan' => 'basic', 'subscription_status' => 'trial', 'trial_ends_at' => now()->addDays(14)]);
        $clientId = DB::table('clients')->insertGetId([
            'org_id' => $otherOrg->id, 'name' => 'Foreign', 'email' => null, 'phone' => null, 'notes' => null, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->deleteJson("/api/clients/{$clientId}", [], $this->authHeader())
            ->assertNotFound();
    }

    // ─── BALANCE ──────────────────────────────────────────────────────

    public function test_get_client_balance(): void
    {
        $clientId = DB::table('clients')->insertGetId([
            'org_id' => $this->org->id, 'name' => 'Balance Client', 'email' => null, 'phone' => null, 'notes' => null, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->getJson("/api/clients/{$clientId}/balance", $this->authHeader());

        $response->assertOk()
            ->assertJsonStructure(['client_id', 'client_name', 'balance_summary']);
    }

    // ─── CLIENT INVOICES ──────────────────────────────────────────────

    public function test_get_client_invoices(): void
    {
        $clientId = DB::table('clients')->insertGetId([
            'org_id' => $this->org->id, 'name' => 'Invoice Client', 'email' => null, 'phone' => null, 'notes' => null, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->getJson("/api/clients/{$clientId}/invoices", $this->authHeader());

        $response->assertOk()
            ->assertJsonStructure(['client_id', 'client_name', 'invoices']);
    }

    public function test_get_invoices_for_nonexistent_client(): void
    {
        $this->getJson('/api/clients/9999/invoices', $this->authHeader())
            ->assertNotFound();
    }
}
