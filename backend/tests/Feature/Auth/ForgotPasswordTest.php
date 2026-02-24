<?php

namespace Tests\Feature\Auth;

use App\Models\Org;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use App\Mail\PasswordResetMail;
use Carbon\Carbon;
use Tests\TestCase;

class ForgotPasswordTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Org $org;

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
        ]);
    }

    public function test_forgot_password_sends_reset_email(): void
    {
        Mail::fake();

        $response = $this->postJson('/api/forgot-password', [
            'email' => 'user@example.com',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'If an account with that email exists, we have sent a password reset link.',
            ]);

        Mail::assertSent(PasswordResetMail::class, function ($mail) {
            return $mail->hasTo('user@example.com');
        });

        $this->assertDatabaseHas('password_resets', [
            'email' => 'user@example.com',
        ]);
    }

    public function test_forgot_password_returns_success_for_nonexistent_email(): void
    {
        Mail::fake();

        $response = $this->postJson('/api/forgot-password', [
            'email' => 'nobody@example.com',
        ]);

        // Should still return success (prevents email enumeration)
        $response->assertOk()
            ->assertJson([
                'success' => true,
            ]);

        Mail::assertNothingSent();
    }

    public function test_forgot_password_requires_email(): void
    {
        $response = $this->postJson('/api/forgot-password', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_forgot_password_requires_valid_email_format(): void
    {
        $response = $this->postJson('/api/forgot-password', [
            'email' => 'not-an-email',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_forgot_password_deletes_previous_tokens(): void
    {
        Mail::fake();

        // Insert an old token
        DB::table('password_resets')->insert([
            'email' => 'user@example.com',
            'token' => Hash::make('old-token'),
            'created_at' => now()->subHour(),
        ]);

        // Request a new one
        $this->postJson('/api/forgot-password', [
            'email' => 'user@example.com',
        ]);

        // Should only have 1 token (old one deleted)
        $this->assertEquals(1, DB::table('password_resets')
            ->where('email', 'user@example.com')
            ->count());
    }
}
