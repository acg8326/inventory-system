<?php

namespace Tests\Feature\Auth;

use App\Models\Org;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckOrgNameTest extends TestCase
{
    use RefreshDatabase;

    public function test_available_org_name_returns_true(): void
    {
        $response = $this->postJson('/api/check-org-name', [
            'org_name' => 'Brand New Org',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'available' => true,
                'message' => 'Organization name is available',
            ]);
    }

    public function test_taken_org_name_returns_false(): void
    {
        Org::create([
            'name' => 'Existing Org',
            'plan' => 'basic',
            'subscription_status' => 'trial',
            'trial_ends_at' => now()->addDays(14),
        ]);

        $response = $this->postJson('/api/check-org-name', [
            'org_name' => 'Existing Org',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'available' => false,
                'message' => 'Organization name is already taken',
            ]);
    }

    public function test_check_org_name_requires_org_name(): void
    {
        $response = $this->postJson('/api/check-org-name', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['org_name']);
    }
}
