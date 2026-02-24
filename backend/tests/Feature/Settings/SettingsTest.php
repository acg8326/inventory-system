<?php

namespace Tests\Feature\Settings;

use App\Models\Org;
use App\Models\OrgSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SettingsTest extends TestCase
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
            'customer_reports_enabled' => true,
            'invoice_customization_enabled' => true,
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

    // ─── GET SETTINGS ────────────────────────────────────────────────

    public function test_get_settings_returns_current_config(): void
    {
        $response = $this->getJson('/api/settings', $this->authHeader());

        $response->assertOk();
        $response->assertJsonFragment([
            'business_type' => 'mixed',
            'invoices_enabled' => true,
            'customer_reports_enabled' => true,
            'default_pricing_mode' => 'flex',
        ]);
    }

    public function test_get_settings_returns_defaults_when_no_settings(): void
    {
        // Delete the settings
        DB::table('org_settings')->where('org_id', $this->org->id)->delete();

        $response = $this->getJson('/api/settings', $this->authHeader());

        $response->assertOk();
        $response->assertJsonFragment([
            'business_type' => 'mixed',
            'invoices_enabled' => true,
            'default_pricing_mode' => 'flex',
        ]);
    }

    public function test_get_settings_requires_auth(): void
    {
        $this->getJson('/api/settings')->assertUnauthorized();
    }

    // ─── UPDATE SETTINGS ─────────────────────────────────────────────

    public function test_update_settings_changes_business_type(): void
    {
        $response = $this->putJson('/api/settings', [
            'business_type' => 'service',
        ], $this->authHeader());

        $response->assertOk();
        $response->assertJson(['ok' => true]);

        // Verify in database
        $settings = DB::table('org_settings')->where('org_id', $this->org->id)->first();
        $this->assertEquals('service', $settings->business_type);
    }

    public function test_update_settings_toggles_features(): void
    {
        $response = $this->putJson('/api/settings', [
            'invoices_enabled' => false,
            'customer_reports_enabled' => false,
        ], $this->authHeader());

        $response->assertOk();

        $settings = DB::table('org_settings')->where('org_id', $this->org->id)->first();
        $this->assertEquals(0, $settings->invoices_enabled);
        $this->assertEquals(0, $settings->customer_reports_enabled);
    }

    public function test_update_settings_changes_pricing_mode(): void
    {
        $response = $this->putJson('/api/settings', [
            'default_pricing_mode' => 'fixed',
        ], $this->authHeader());

        $response->assertOk();

        $settings = DB::table('org_settings')->where('org_id', $this->org->id)->first();
        $this->assertEquals('fixed', $settings->default_pricing_mode);
    }

    public function test_update_settings_changes_tax_rate(): void
    {
        $response = $this->putJson('/api/settings', [
            'default_tax_rate' => 15.50,
        ], $this->authHeader());

        $response->assertOk();

        $settings = DB::table('org_settings')->where('org_id', $this->org->id)->first();
        $this->assertEquals(15.50, (float) $settings->default_tax_rate);
    }

    public function test_update_settings_validates_business_type(): void
    {
        $response = $this->putJson('/api/settings', [
            'business_type' => 'invalid_type',
        ], $this->authHeader());

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('business_type');
    }

    public function test_update_settings_validates_pricing_mode(): void
    {
        $response = $this->putJson('/api/settings', [
            'default_pricing_mode' => 'dynamic',
        ], $this->authHeader());

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('default_pricing_mode');
    }

    public function test_update_settings_validates_tax_rate_range(): void
    {
        // Tax rate above 100
        $response = $this->putJson('/api/settings', [
            'default_tax_rate' => 150,
        ], $this->authHeader());

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('default_tax_rate');

        // Tax rate below 0
        $response = $this->putJson('/api/settings', [
            'default_tax_rate' => -5,
        ], $this->authHeader());

        $response->assertStatus(422);
    }

    public function test_update_settings_changes_inventory_options(): void
    {
        $response = $this->putJson('/api/settings', [
            'allow_stock_restoration' => false,
            'require_void_approval' => true,
            'void_time_limit_hours' => 48,
        ], $this->authHeader());

        $response->assertOk();

        $settings = DB::table('org_settings')->where('org_id', $this->org->id)->first();
        $this->assertEquals(0, $settings->allow_stock_restoration);
        $this->assertEquals(1, $settings->require_void_approval);
        $this->assertEquals(48, $settings->void_time_limit_hours);
    }

    public function test_update_settings_returns_affected_keys(): void
    {
        $response = $this->putJson('/api/settings', [
            'business_type' => 'product',
            'invoices_enabled' => true,
        ], $this->authHeader());

        $response->assertOk();
        $response->assertJsonFragment(['ok' => true]);
        $data = $response->json();
        $this->assertContains('business_type', $data['affected_settings']);
        $this->assertContains('invoices_enabled', $data['affected_settings']);
    }

    public function test_update_settings_requires_auth(): void
    {
        $this->putJson('/api/settings', ['business_type' => 'service'])->assertUnauthorized();
    }

    // ─── RESET SETTINGS ──────────────────────────────────────────────

    public function test_reset_settings_restores_defaults(): void
    {
        // First change some settings
        DB::table('org_settings')->where('org_id', $this->org->id)->update([
            'business_type' => 'service',
            'invoices_enabled' => false,
            'default_pricing_mode' => 'fixed',
        ]);

        $response = $this->postJson('/api/settings/reset', [], $this->authHeader());

        $response->assertOk();
        $response->assertJson(['ok' => true]);

        // Verify defaults restored
        $settings = DB::table('org_settings')->where('org_id', $this->org->id)->first();
        $this->assertEquals('mixed', $settings->business_type);
        $this->assertEquals(1, $settings->invoices_enabled);
        $this->assertEquals('flex', $settings->default_pricing_mode);
        $this->assertEquals(12.00, (float) $settings->default_tax_rate);
    }

    public function test_reset_settings_requires_auth(): void
    {
        $this->postJson('/api/settings/reset')->assertUnauthorized();
    }

    // ─── FEATURES ────────────────────────────────────────────────────

    public function test_features_returns_feature_flags(): void
    {
        $response = $this->getJson('/api/settings/features', $this->authHeader());

        $response->assertOk();
        $data = $response->json();
        $this->assertArrayHasKey('features', $data);
        $this->assertArrayHasKey('organization_id', $data);
        // SQLite returns 0/1 for boolean columns, so cast to bool
        $this->assertTrue((bool) $data['features']['invoices']);
        $this->assertTrue((bool) $data['features']['customer_reports']);
        $this->assertEquals('flex', $data['features']['pricing_mode']);
        $this->assertEquals('mixed', $data['features']['business_type']);
    }

    public function test_features_reflects_disabled_modules(): void
    {
        DB::table('org_settings')->where('org_id', $this->org->id)->update([
            'invoices_enabled' => false,
            'customer_reports_enabled' => false,
        ]);

        $response = $this->getJson('/api/settings/features', $this->authHeader());

        $response->assertOk();
        $data = $response->json();
        $this->assertFalse((bool) $data['features']['invoices']);
        $this->assertFalse((bool) $data['features']['customer_reports']);
    }

    public function test_features_requires_auth(): void
    {
        $this->getJson('/api/settings/features')->assertUnauthorized();
    }

    // ─── VALIDATE SETTINGS ───────────────────────────────────────────

    public function test_validate_passes_with_valid_data(): void
    {
        $response = $this->postJson('/api/settings/validate', [
            'business_type' => 'product',
            'invoices_enabled' => true,
        ], $this->authHeader());

        $response->assertOk();
        $response->assertJson([
            'valid' => true,
            'message' => 'Settings validation passed',
        ]);
    }

    public function test_validate_fails_with_invalid_data(): void
    {
        $response = $this->postJson('/api/settings/validate', [
            'business_type' => 'invalid',
        ], $this->authHeader());

        $response->assertStatus(422);
        $response->assertJson(['valid' => false]);
    }

    public function test_validate_returns_validated_keys(): void
    {
        $response = $this->postJson('/api/settings/validate', [
            'business_type' => 'service',
            'default_pricing_mode' => 'fixed',
        ], $this->authHeader());

        $response->assertOk();
        $data = $response->json();
        $this->assertContains('business_type', $data['validated_settings']);
        $this->assertContains('default_pricing_mode', $data['validated_settings']);
    }

    public function test_validate_requires_auth(): void
    {
        $this->postJson('/api/settings/validate', ['business_type' => 'service'])->assertUnauthorized();
    }

    // ─── GET INVENTORY MODE ──────────────────────────────────────────

    public function test_get_inventory_mode_returns_current_mode(): void
    {
        $response = $this->getJson('/api/settings/inventory-mode', $this->authHeader());

        $response->assertOk();
        $data = $response->json();
        $this->assertArrayHasKey('inventory_mode', $data);
        $this->assertArrayHasKey('is_invoice_based', $data);
        $this->assertArrayHasKey('is_usage_based', $data);
    }

    public function test_get_inventory_mode_defaults_when_no_settings(): void
    {
        DB::table('org_settings')->where('org_id', $this->org->id)->delete();

        $response = $this->getJson('/api/settings/inventory-mode', $this->authHeader());

        $response->assertOk();
        $data = $response->json();
        $this->assertEquals('invoice_based', $data['inventory_mode']);
        $this->assertTrue($data['is_invoice_based']);
        $this->assertFalse($data['is_usage_based']);
    }

    public function test_get_inventory_mode_requires_auth(): void
    {
        $this->getJson('/api/settings/inventory-mode')->assertUnauthorized();
    }

    // ─── UPDATE INVENTORY MODE ───────────────────────────────────────

    public function test_update_inventory_mode_validates_required_field(): void
    {
        $response = $this->putJson('/api/settings/inventory-mode', [], $this->authHeader());

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('inventory_mode');
    }

    public function test_update_inventory_mode_validates_allowed_values(): void
    {
        $response = $this->putJson('/api/settings/inventory-mode', [
            'inventory_mode' => 'invalid_mode',
        ], $this->authHeader());

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('inventory_mode');
    }

    public function test_update_inventory_mode_requires_auth(): void
    {
        $this->putJson('/api/settings/inventory-mode', [
            'inventory_mode' => 'invoice_based',
        ])->assertUnauthorized();
    }

    // ─── EXPIRED SUBSCRIPTION ────────────────────────────────────────

    public function test_settings_accessible_when_subscription_expired(): void
    {
        // Settings are in the "alwaysAllowed" list in CheckSubscription
        $this->org->update([
            'subscription_status' => 'trial',
            'trial_ends_at' => now()->subDay(),
        ]);

        $response = $this->getJson('/api/settings', $this->authHeader());

        // Settings should still be accessible (they're in the alwaysAllowed list)
        $response->assertOk();
    }
}
