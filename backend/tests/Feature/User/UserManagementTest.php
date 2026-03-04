<?php

namespace Tests\Feature\User;

use App\Models\Org;
use App\Models\OrgSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Org $org;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->org = Org::create([
            'name' => 'Test Org',
            'plan' => 'growth', // Growth plan allows up to 5 users
            'subscription_status' => 'trial',
            'trial_ends_at' => now()->addDays(14),
        ]);

        OrgSetting::create([
            'org_id' => $this->org->id,
            'business_type' => 'mixed',
            'invoices_enabled' => true,
            'default_pricing_mode' => 'flex',
        ]);

        $this->admin = User::factory()->create([
            'org_id' => $this->org->id,
            'role' => 'admin',
        ]);

        $this->token = $this->admin->createToken('test')->plainTextToken;
    }

    private function authHeader(): array
    {
        return ['Authorization' => "Bearer {$this->token}"];
    }

    // ─── INDEX ────────────────────────────────────────────────────────

    public function test_list_users_returns_org_users(): void
    {
        User::factory()->create(['org_id' => $this->org->id, 'role' => 'staff']);

        $response = $this->getJson('/api/users', $this->authHeader());

        $response->assertOk()
            ->assertJsonStructure(['users', 'meta'])
            ->assertJsonPath('meta.total', 2);
    }

    public function test_list_users_includes_plan_limits(): void
    {
        $response = $this->getJson('/api/users', $this->authHeader());

        $response->assertOk()
            ->assertJsonPath('meta.limit', 5); // Growth plan = 5 users
    }

    public function test_list_users_requires_authentication(): void
    {
        $this->getJson('/api/users')->assertUnauthorized();
    }

    // ─── STORE ────────────────────────────────────────────────────────

    public function test_create_user_with_valid_data(): void
    {
        $response = $this->postJson('/api/users', [
            'name' => 'New Staff',
            'email' => 'staff@test.com',
            'role' => 'staff',
            'password' => 'password123',
        ], $this->authHeader());

        $response->assertCreated()
            ->assertJsonPath('user.name', 'New Staff')
            ->assertJsonPath('user.role', 'staff');

        $this->assertDatabaseHas('users', [
            'org_id' => $this->org->id,
            'email' => 'staff@test.com',
            'role' => 'staff',
        ]);
    }

    public function test_create_user_generates_password_when_omitted(): void
    {
        $response = $this->postJson('/api/users', [
            'name' => 'Auto Pass',
            'email' => 'auto@test.com',
            'role' => 'staff',
        ], $this->authHeader());

        $response->assertCreated()
            ->assertJsonStructure(['temporary_password', 'password_notice']);
    }

    public function test_create_user_fails_with_duplicate_email_in_org(): void
    {
        User::factory()->create([
            'org_id' => $this->org->id,
            'email' => 'existing@test.com',
        ]);

        $response = $this->postJson('/api/users', [
            'name' => 'Duplicate',
            'email' => 'existing@test.com',
            'role' => 'staff',
        ], $this->authHeader());

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_create_user_requires_valid_role(): void
    {
        $response = $this->postJson('/api/users', [
            'name' => 'Bad Role',
            'email' => 'bad@test.com',
            'role' => 'superadmin',
        ], $this->authHeader());

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('role');
    }

    public function test_create_user_respects_plan_user_limit(): void
    {
        // Basic plan allows 1 user
        $this->org->update(['plan' => 'basic']);

        // Admin already exists (1 user), try to add a second
        $response = $this->postJson('/api/users', [
            'name' => 'Over Limit',
            'email' => 'over@test.com',
            'role' => 'staff',
        ], $this->authHeader());

        $response->assertStatus(403)
            ->assertJsonPath('upgrade_required', true);
    }

    // ─── SHOW ─────────────────────────────────────────────────────────

    public function test_show_user(): void
    {
        $staff = User::factory()->create([
            'org_id' => $this->org->id,
            'role' => 'staff',
        ]);

        $response = $this->getJson("/api/users/{$staff->id}", $this->authHeader());

        $response->assertOk()
            ->assertJsonFragment(['email' => $staff->email]);
    }

    public function test_show_user_not_found(): void
    {
        $this->getJson('/api/users/9999', $this->authHeader())
            ->assertNotFound();
    }

    public function test_cannot_view_another_orgs_user(): void
    {
        $otherOrg = Org::create(['name' => 'Other', 'plan' => 'basic', 'subscription_status' => 'trial', 'trial_ends_at' => now()->addDays(14)]);
        $otherUser = User::factory()->create(['org_id' => $otherOrg->id]);

        $this->getJson("/api/users/{$otherUser->id}", $this->authHeader())
            ->assertNotFound();
    }

    // ─── UPDATE ───────────────────────────────────────────────────────

    public function test_update_user_name(): void
    {
        $staff = User::factory()->create([
            'org_id' => $this->org->id,
            'role' => 'staff',
        ]);

        $response = $this->putJson("/api/users/{$staff->id}", [
            'name' => 'Updated Name',
        ], $this->authHeader());

        $response->assertOk()
            ->assertJsonPath('user.name', 'Updated Name');
    }

    public function test_update_user_role(): void
    {
        $staff = User::factory()->create([
            'org_id' => $this->org->id,
            'role' => 'staff',
        ]);

        $response = $this->putJson("/api/users/{$staff->id}", [
            'role' => 'admin',
        ], $this->authHeader());

        $response->assertOk()
            ->assertJsonPath('user.role', 'admin');
    }

    public function test_cannot_demote_self_if_only_admin(): void
    {
        // Only 1 admin in the org (the test admin)
        $response = $this->putJson("/api/users/{$this->admin->id}", [
            'role' => 'staff',
        ], $this->authHeader());

        $response->assertStatus(403)
            ->assertJsonFragment(['error' => 'Cannot demote yourself']);
    }

    // ─── DESTROY ──────────────────────────────────────────────────────

    public function test_delete_user(): void
    {
        $staff = User::factory()->create([
            'org_id' => $this->org->id,
            'role' => 'staff',
        ]);

        $response = $this->deleteJson("/api/users/{$staff->id}", [], $this->authHeader());

        $response->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $staff->id]);
    }

    public function test_cannot_delete_yourself(): void
    {
        $response = $this->deleteJson("/api/users/{$this->admin->id}", [], $this->authHeader());

        $response->assertStatus(403)
            ->assertJsonFragment(['error' => 'Cannot delete yourself']);
    }

    public function test_cannot_delete_user_from_another_org(): void
    {
        $otherOrg = Org::create(['name' => 'Other', 'plan' => 'basic', 'subscription_status' => 'trial', 'trial_ends_at' => now()->addDays(14)]);
        $otherUser = User::factory()->create(['org_id' => $otherOrg->id]);

        $this->deleteJson("/api/users/{$otherUser->id}", [], $this->authHeader())
            ->assertNotFound();
    }

    // ─── ROLES ────────────────────────────────────────────────────────

    public function test_get_available_roles(): void
    {
        $response = $this->getJson('/api/users/roles', $this->authHeader());

        $response->assertOk()
            ->assertJsonStructure(['roles']);

        $roleSlugs = collect($response->json('roles'))->pluck('value')->all();
        $this->assertContains('admin', $roleSlugs);
        $this->assertContains('staff', $roleSlugs);
    }

    // ─── RESEND INVITE ────────────────────────────────────────────────

    public function test_resend_invite_generates_new_password(): void
    {
        $staff = User::factory()->create([
            'org_id' => $this->org->id,
            'role' => 'staff',
        ]);

        $response = $this->postJson("/api/users/{$staff->id}/resend-invite", [], $this->authHeader());

        $response->assertOk()
            ->assertJsonStructure(['temporary_password']);
    }

    public function test_resend_invite_user_not_found(): void
    {
        $this->postJson('/api/users/9999/resend-invite', [], $this->authHeader())
            ->assertNotFound();
    }
}
