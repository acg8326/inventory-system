<?php

namespace Tests\Feature\Auth;

use App\Models\Org;
use App\Models\OrgSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserProfileTest extends TestCase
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
        ]);

        $this->user = User::factory()->create([
            'org_id' => $this->org->id,
            'name' => 'Original Name',
            'email' => 'user@example.com',
            'role' => 'admin',
        ]);

        $this->token = $this->user->createToken('test')->plainTextToken;
    }

    public function test_get_authenticated_user(): void
    {
        $response = $this->getJson('/api/user', [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertOk()
            ->assertJson([
                'user' => [
                    'id' => $this->user->id,
                    'name' => 'Original Name',
                    'email' => 'user@example.com',
                    'org_id' => $this->org->id,
                    'role' => 'admin',
                ],
            ]);
    }

    public function test_get_user_requires_authentication(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_update_profile_name(): void
    {
        $response = $this->putJson('/api/profile', [
            'name' => 'Updated Name',
        ], [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'user' => [
                    'name' => 'Updated Name',
                    'email' => 'user@example.com',
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $this->user->id,
            'name' => 'Updated Name',
        ]);
    }

    public function test_update_profile_requires_name(): void
    {
        $response = $this->putJson('/api/profile', [], [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    }

    public function test_update_profile_requires_authentication(): void
    {
        $this->putJson('/api/profile', [
            'name' => 'Updated Name',
        ])->assertUnauthorized();
    }
}
