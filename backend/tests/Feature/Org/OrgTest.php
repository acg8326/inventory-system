<?php

namespace Tests\Feature\Org;

use App\Models\Org;
use App\Models\OrgSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrgTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Org $org;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->org = Org::create([
            'name' => 'Test Organization',
            'plan' => 'basic',
            'subscription_status' => 'trial',
            'trial_ends_at' => now()->addDays(14),
            'address' => '123 Test St',
            'phone' => '555-0100',
            'email' => 'org@test.com',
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

    // ─── INDEX (Current Org) ─────────────────────────────────────────

    public function test_index_returns_current_org(): void
    {
        $response = $this->getJson('/api/orgs', $this->authHeader());

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);
        $data = $response->json('data');
        $this->assertEquals('Test Organization', $data['name']);
    }

    public function test_index_requires_auth(): void
    {
        $this->getJson('/api/orgs')->assertUnauthorized();
    }

    // ─── SHOW ────────────────────────────────────────────────────────

    public function test_show_returns_org_by_id(): void
    {
        $response = $this->getJson("/api/orgs/{$this->org->id}", $this->authHeader());

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);
        $data = $response->json('data');
        $this->assertEquals('Test Organization', $data['name']);
    }

    public function test_show_returns_404_for_nonexistent_org(): void
    {
        $response = $this->getJson('/api/orgs/99999', $this->authHeader());

        $response->assertStatus(404);
        $response->assertJson(['success' => false]);
    }

    public function test_show_requires_auth(): void
    {
        $this->getJson("/api/orgs/{$this->org->id}")->assertUnauthorized();
    }

    // ─── UPDATE CURRENT ──────────────────────────────────────────────

    public function test_update_current_org_updates_fields(): void
    {
        $response = $this->postJson('/api/orgs/update', [
            'name' => 'Updated Org Name',
            'address' => '456 New St',
            'phone' => '555-9999',
            'email' => 'updated@test.com',
            'tin' => 'TIN-123456',
            'website' => 'https://example.com',
        ], $this->authHeader());

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'message' => 'Organization updated successfully',
        ]);

        $data = $response->json('data');
        $this->assertEquals('Updated Org Name', $data['name']);
        $this->assertEquals('456 New St', $data['address']);
        $this->assertEquals('555-9999', $data['phone']);
        $this->assertEquals('updated@test.com', $data['email']);
        $this->assertEquals('TIN-123456', $data['tin']);
        $this->assertEquals('https://example.com', $data['website']);
    }

    public function test_update_current_org_requires_name(): void
    {
        $response = $this->postJson('/api/orgs/update', [
            'address' => 'No Name Address',
        ], $this->authHeader());

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('name');
    }

    public function test_update_current_org_validates_email(): void
    {
        $response = $this->postJson('/api/orgs/update', [
            'name' => 'Test Org',
            'email' => 'not-an-email',
        ], $this->authHeader());

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('email');
    }

    public function test_update_current_org_validates_website(): void
    {
        $response = $this->postJson('/api/orgs/update', [
            'name' => 'Test Org',
            'website' => 'not-a-url',
        ], $this->authHeader());

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('website');
    }

    public function test_update_current_org_allows_nullable_fields(): void
    {
        $response = $this->postJson('/api/orgs/update', [
            'name' => 'Minimal Org',
        ], $this->authHeader());

        $response->assertOk();
        $data = $response->json('data');
        $this->assertEquals('Minimal Org', $data['name']);
    }

    public function test_update_current_org_remove_logo(): void
    {
        // First set a logo path in the org
        DB::table('orgs')->where('id', $this->org->id)->update([
            'logo_path' => 'logos/test/logo.png',
            'logo_url' => '/storage/logos/test/logo.png',
        ]);

        Storage::fake('public');

        $response = $this->postJson('/api/orgs/update', [
            'name' => 'Test Organization',
            'remove_logo' => 'true',
        ], $this->authHeader());

        $response->assertOk();
        $data = $response->json('data');
        $this->assertNull($data['logo_url']);
    }

    public function test_update_current_org_requires_auth(): void
    {
        $this->postJson('/api/orgs/update', ['name' => 'Test'])->assertUnauthorized();
    }

    public function test_update_current_org_persists_to_database(): void
    {
        $this->postJson('/api/orgs/update', [
            'name' => 'Persisted Name',
            'phone' => '555-1234',
        ], $this->authHeader())->assertOk();

        $org = DB::table('orgs')->where('id', $this->org->id)->first();
        $this->assertEquals('Persisted Name', $org->name);
        $this->assertEquals('555-1234', $org->phone);
    }

    // ─── SUBSCRIPTION ────────────────────────────────────────────────

    public function test_org_accessible_when_subscription_expired(): void
    {
        // Orgs are in the "alwaysAllowed" list in CheckSubscription
        $this->org->update([
            'subscription_status' => 'trial',
            'trial_ends_at' => now()->subDay(),
        ]);

        $response = $this->getJson('/api/orgs', $this->authHeader());

        $response->assertOk();
    }
}
