<?php

namespace Tests\Feature\Auth;

use App\Models\Org;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;
use Tests\TestCase;

class ResetPasswordTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Org $org;
    private string $plainToken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->org = Org::create([
            'name' => 'Test Org',
            'plan' => 'basic',
            'subscription_status' => 'trial',
            'trial_ends_at' => now()->addDays(14),
        ]);

        $this->user = User::factory()->create([
            'org_id' => $this->org->id,
            'email' => 'user@example.com',
            'password' => 'oldpassword123',
        ]);

        // Create a valid reset token
        $this->plainToken = 'valid-reset-token-string-64-chars-long-for-testing-purposes-here';
        DB::table('password_resets')->insert([
            'email' => 'user@example.com',
            'token' => Hash::make($this->plainToken),
            'created_at' => now(),
        ]);
    }

    public function test_user_can_reset_password_with_valid_token(): void
    {
        $response = $this->postJson('/api/reset-password', [
            'email' => 'user@example.com',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
            'token' => $this->plainToken,
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Password has been reset successfully. You can now log in with your new password.',
            ]);

        // Verify can login with new password
        $this->postJson('/api/login', [
            'email' => 'user@example.com',
            'password' => 'newpassword123',
        ])->assertOk();

        // Verify cannot login with old password
        $this->postJson('/api/login', [
            'email' => 'user@example.com',
            'password' => 'oldpassword123',
        ])->assertUnprocessable();
    }

    public function test_reset_password_deletes_token_after_use(): void
    {
        $this->postJson('/api/reset-password', [
            'email' => 'user@example.com',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
            'token' => $this->plainToken,
        ]);

        $this->assertDatabaseMissing('password_resets', [
            'email' => 'user@example.com',
        ]);
    }

    public function test_reset_password_revokes_all_existing_tokens(): void
    {
        // Create an API token first
        $this->user->createToken('existing-token');
        $this->assertEquals(1, $this->user->tokens()->count());

        $this->postJson('/api/reset-password', [
            'email' => 'user@example.com',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
            'token' => $this->plainToken,
        ]);

        // All tokens should be revoked
        $this->assertEquals(0, $this->user->fresh()->tokens()->count());
    }

    public function test_reset_password_fails_with_wrong_token(): void
    {
        $response = $this->postJson('/api/reset-password', [
            'email' => 'user@example.com',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
            'token' => 'wrong-token',
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'Invalid or expired password reset link.',
            ]);
    }

    public function test_reset_password_fails_with_expired_token(): void
    {
        // Update token to be 61 minutes old (expired)
        DB::table('password_resets')
            ->where('email', 'user@example.com')
            ->update(['created_at' => now()->subMinutes(61)]);

        $response = $this->postJson('/api/reset-password', [
            'email' => 'user@example.com',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
            'token' => $this->plainToken,
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'Password reset link has expired. Please request a new one.',
            ]);
    }

    public function test_reset_password_fails_for_nonexistent_email(): void
    {
        $response = $this->postJson('/api/reset-password', [
            'email' => 'nobody@example.com',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
            'token' => $this->plainToken,
        ]);

        $response->assertStatus(400)
            ->assertJson(['success' => false]);
    }

    public function test_reset_password_requires_all_fields(): void
    {
        $response = $this->postJson('/api/reset-password', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password', 'token']);
    }

    public function test_reset_password_requires_password_confirmation(): void
    {
        $response = $this->postJson('/api/reset-password', [
            'email' => 'user@example.com',
            'password' => 'newpassword123',
            'token' => $this->plainToken,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    }

    public function test_reset_password_requires_minimum_password_length(): void
    {
        $response = $this->postJson('/api/reset-password', [
            'email' => 'user@example.com',
            'password' => 'short',
            'password_confirmation' => 'short',
            'token' => $this->plainToken,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    }
}
