<?php

namespace Tests\Feature\Auth;

use App\Models\Org;
use App\Models\OrgSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ChangePasswordTest extends TestCase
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
            'password' => 'currentpassword',
        ]);

        $this->token = $this->user->createToken('test')->plainTextToken;
    }

    public function test_user_can_change_password(): void
    {
        $response = $this->putJson('/api/change-password', [
            'current_password' => 'currentpassword',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ], [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Password changed successfully',
            ]);

        // Verify new password works for login
        $this->postJson('/api/login', [
            'email' => $this->user->email,
            'password' => 'newpassword123',
        ])->assertOk();
    }

    public function test_change_password_fails_with_wrong_current_password(): void
    {
        $response = $this->putJson('/api/change-password', [
            'current_password' => 'wrongpassword',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ], [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'Current password is incorrect',
            ]);
    }

    public function test_change_password_requires_confirmation(): void
    {
        $response = $this->putJson('/api/change-password', [
            'current_password' => 'currentpassword',
            'password' => 'newpassword123',
        ], [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    }

    public function test_change_password_requires_minimum_length(): void
    {
        $response = $this->putJson('/api/change-password', [
            'current_password' => 'currentpassword',
            'password' => 'short',
            'password_confirmation' => 'short',
        ], [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    }

    public function test_change_password_requires_authentication(): void
    {
        $this->putJson('/api/change-password', [
            'current_password' => 'currentpassword',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertUnauthorized();
    }
}
