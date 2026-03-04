<?php

namespace Tests\Feature\Auth;

use App\Models\Org;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_with_valid_data(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'org_name' => 'Acme Corp',
        ]);

        $response->assertCreated()
            ->assertJsonStructure([
                'access_token',
                'token_type',
                'user' => ['id', 'name', 'email', 'org_id', 'role'],
                'organization' => ['id', 'name', 'plan'],
                'subscription' => ['status', 'trial_ends_at', 'days_remaining', 'is_trial'],
            ])
            ->assertJson([
                'token_type' => 'Bearer',
                'user' => [
                    'name' => 'John Doe',
                    'email' => 'john@example.com',
                    'role' => 'admin',
                ],
                'organization' => [
                    'name' => 'Acme Corp',
                    'plan' => 'basic',
                ],
                'subscription' => [
                    'status' => 'trial',
                    'days_remaining' => 14,
                    'is_trial' => true,
                ],
            ]);

        $this->assertDatabaseHas('users', ['email' => 'john@example.com']);
        $this->assertDatabaseHas('orgs', ['name' => 'Acme Corp', 'plan' => 'basic']);
        $this->assertDatabaseHas('org_settings', ['business_type' => 'mixed']);
    }

    public function test_register_defaults_to_basic_plan(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'org_name' => 'Jane Corp',
        ]);

        $response->assertCreated()
            ->assertJson([
                'organization' => ['plan' => 'basic'],
            ]);

        $this->assertDatabaseHas('orgs', [
            'name' => 'Jane Corp',
            'plan' => 'basic',
            'subscription_status' => 'trial',
        ]);
    }

    public function test_register_with_growth_plan(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Growth User',
            'email' => 'growth@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'org_name' => 'Growth Corp',
            'plan' => 'growth',
        ]);

        $response->assertCreated()
            ->assertJson([
                'organization' => ['plan' => 'growth'],
            ]);

        $this->assertDatabaseHas('orgs', [
            'name' => 'Growth Corp',
            'plan' => 'growth',
        ]);
    }

    public function test_register_creates_14_day_trial(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Trial User',
            'email' => 'trial@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'org_name' => 'Trial Corp',
        ]);

        $response->assertCreated()
            ->assertJson([
                'subscription' => [
                    'status' => 'trial',
                    'days_remaining' => 14,
                    'is_trial' => true,
                ],
            ]);
    }

    public function test_register_first_user_is_always_admin(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'org_name' => 'Admin Corp',
        ]);

        $response->assertCreated()
            ->assertJson([
                'user' => ['role' => 'admin'],
            ]);
    }

    public function test_register_returns_usable_token(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Token User',
            'email' => 'token@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'org_name' => 'Token Corp',
        ]);

        $token = $response->json('access_token');

        $this->getJson('/api/user', [
            'Authorization' => "Bearer {$token}",
        ])->assertOk()
            ->assertJson([
                'user' => ['email' => 'token@example.com'],
            ]);
    }

    public function test_register_fails_with_duplicate_email(): void
    {
        // Create an existing org + user
        $org = Org::create([
            'name' => 'Existing Org',
            'plan' => 'basic',
            'subscription_status' => 'trial',
            'trial_ends_at' => now()->addDays(14),
        ]);
        User::factory()->create([
            'org_id' => $org->id,
            'email' => 'existing@example.com',
        ]);

        $response = $this->postJson('/api/register', [
            'name' => 'Duplicate User',
            'email' => 'existing@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'org_name' => 'Another Org',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_register_fails_with_duplicate_org_name(): void
    {
        Org::create([
            'name' => 'Taken Org',
            'plan' => 'basic',
            'subscription_status' => 'trial',
            'trial_ends_at' => now()->addDays(14),
        ]);

        $response = $this->postJson('/api/register', [
            'name' => 'New User',
            'email' => 'new@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'org_name' => 'Taken Org',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['org_name']);
    }

    public function test_register_fails_with_short_password(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Short Pass',
            'email' => 'short@example.com',
            'password' => 'abc',
            'password_confirmation' => 'abc',
            'org_name' => 'Short Corp',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    }

    public function test_register_fails_without_password_confirmation(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'No Confirm',
            'email' => 'noconfirm@example.com',
            'password' => 'password123',
            'org_name' => 'Confirm Corp',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    }

    public function test_register_fails_with_mismatched_password_confirmation(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Mismatch User',
            'email' => 'mismatch@example.com',
            'password' => 'password123',
            'password_confirmation' => 'different456',
            'org_name' => 'Mismatch Corp',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    }

    public function test_register_fails_with_invalid_plan(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Bad Plan',
            'email' => 'badplan@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'org_name' => 'BadPlan Corp',
            'plan' => 'enterprise',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['plan']);
    }

    public function test_register_requires_all_fields(): void
    {
        $response = $this->postJson('/api/register', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password', 'org_name']);
    }
}
