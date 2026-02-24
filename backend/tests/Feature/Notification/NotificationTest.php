<?php

namespace Tests\Feature\Notification;

use App\Models\Org;
use App\Models\OrgSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationTest extends TestCase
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

    /**
     * Helper to insert a notification into the database.
     */
    private function seedNotification(bool $read = false, ?string $createdAt = null): string
    {
        $id = Str::uuid()->toString();

        DB::table('notifications')->insert([
            'id' => $id,
            'type' => 'App\\Notifications\\TestNotification',
            'notifiable_type' => 'App\\Models\\User',
            'notifiable_id' => $this->user->id,
            'data' => json_encode(['message' => 'Test notification', 'type' => 'info']),
            'read_at' => $read ? now() : null,
            'created_at' => $createdAt ?? now(),
            'updated_at' => $createdAt ?? now(),
        ]);

        return $id;
    }

    // ─── INDEX ────────────────────────────────────────────────────────

    public function test_index_returns_paginated_notifications(): void
    {
        $this->seedNotification();
        $this->seedNotification(read: true);
        $this->seedNotification();

        $response = $this->getJson('/api/notifications', $this->authHeader());

        $response->assertOk();
        $response->assertJson(['success' => true]);
        $data = $response->json();
        $this->assertCount(3, $data['data']);
        $this->assertArrayHasKey('pagination', $data);
        $this->assertEquals(3, $data['pagination']['total']);
    }

    public function test_index_includes_unread_count(): void
    {
        $this->seedNotification();          // unread
        $this->seedNotification(read: true); // read
        $this->seedNotification();          // unread

        $response = $this->getJson('/api/notifications', $this->authHeader());

        $response->assertOk();
        $this->assertEquals(2, $response->json('unread_count'));
    }

    public function test_index_respects_per_page(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->seedNotification();
        }

        $response = $this->getJson('/api/notifications?per_page=2', $this->authHeader());

        $response->assertOk();
        $this->assertCount(2, $response->json('data'));
        $this->assertEquals(5, $response->json('pagination.total'));
        $this->assertEquals(3, $response->json('pagination.last_page'));
    }

    public function test_index_returns_empty_when_no_notifications(): void
    {
        $response = $this->getJson('/api/notifications', $this->authHeader());

        $response->assertOk();
        $this->assertEmpty($response->json('data'));
        $this->assertEquals(0, $response->json('unread_count'));
    }

    public function test_index_only_returns_own_notifications(): void
    {
        // Create notification for this user
        $this->seedNotification();

        // Create notification for another user
        $otherUser = User::factory()->create(['org_id' => $this->org->id]);
        DB::table('notifications')->insert([
            'id' => Str::uuid()->toString(),
            'type' => 'App\\Notifications\\TestNotification',
            'notifiable_type' => 'App\\Models\\User',
            'notifiable_id' => $otherUser->id,
            'data' => json_encode(['message' => 'Other user notification']),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->getJson('/api/notifications', $this->authHeader());

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
    }

    public function test_index_requires_auth(): void
    {
        $this->getJson('/api/notifications')->assertUnauthorized();
    }

    // ─── UNREAD COUNT ────────────────────────────────────────────────

    public function test_unread_count_returns_correct_count(): void
    {
        $this->seedNotification();          // unread
        $this->seedNotification();          // unread
        $this->seedNotification(read: true); // read

        $response = $this->getJson('/api/notifications/unread-count', $this->authHeader());

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'unread_count' => 2,
        ]);
    }

    public function test_unread_count_returns_zero_when_all_read(): void
    {
        $this->seedNotification(read: true);
        $this->seedNotification(read: true);

        $response = $this->getJson('/api/notifications/unread-count', $this->authHeader());

        $response->assertOk();
        $this->assertEquals(0, $response->json('unread_count'));
    }

    public function test_unread_count_returns_zero_when_empty(): void
    {
        $response = $this->getJson('/api/notifications/unread-count', $this->authHeader());

        $response->assertOk();
        $this->assertEquals(0, $response->json('unread_count'));
    }

    public function test_unread_count_requires_auth(): void
    {
        $this->getJson('/api/notifications/unread-count')->assertUnauthorized();
    }

    // ─── MARK AS READ ────────────────────────────────────────────────

    public function test_mark_as_read_marks_single_notification(): void
    {
        $notifId = $this->seedNotification();

        $response = $this->postJson("/api/notifications/{$notifId}/read", [], $this->authHeader());

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'message' => 'Notification marked as read',
        ]);

        // Verify it's marked as read in database
        $notif = DB::table('notifications')->where('id', $notifId)->first();
        $this->assertNotNull($notif->read_at);
    }

    public function test_mark_as_read_returns_404_for_nonexistent(): void
    {
        $fakeId = Str::uuid()->toString();

        $response = $this->postJson("/api/notifications/{$fakeId}/read", [], $this->authHeader());

        $response->assertStatus(404);
        $response->assertJson([
            'success' => false,
            'message' => 'Notification not found',
        ]);
    }

    public function test_mark_as_read_cannot_read_other_users_notification(): void
    {
        // Create notification for another user
        $otherUser = User::factory()->create(['org_id' => $this->org->id]);
        $otherNotifId = Str::uuid()->toString();
        DB::table('notifications')->insert([
            'id' => $otherNotifId,
            'type' => 'App\\Notifications\\TestNotification',
            'notifiable_type' => 'App\\Models\\User',
            'notifiable_id' => $otherUser->id,
            'data' => json_encode(['message' => 'Private']),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->postJson("/api/notifications/{$otherNotifId}/read", [], $this->authHeader());

        $response->assertStatus(404);
    }

    public function test_mark_as_read_requires_auth(): void
    {
        $notifId = Str::uuid()->toString();
        $this->postJson("/api/notifications/{$notifId}/read")->assertUnauthorized();
    }

    // ─── MARK ALL AS READ ────────────────────────────────────────────

    public function test_mark_all_as_read_marks_all_notifications(): void
    {
        $id1 = $this->seedNotification();
        $id2 = $this->seedNotification();
        $id3 = $this->seedNotification();

        $response = $this->postJson('/api/notifications/read-all', [], $this->authHeader());

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'message' => 'All notifications marked as read',
        ]);

        // Verify all are read
        $unread = DB::table('notifications')
            ->where('notifiable_id', $this->user->id)
            ->whereNull('read_at')
            ->count();
        $this->assertEquals(0, $unread);
    }

    public function test_mark_all_as_read_does_not_affect_other_users(): void
    {
        $this->seedNotification();

        // Another user's notification
        $otherUser = User::factory()->create(['org_id' => $this->org->id]);
        DB::table('notifications')->insert([
            'id' => Str::uuid()->toString(),
            'type' => 'App\\Notifications\\TestNotification',
            'notifiable_type' => 'App\\Models\\User',
            'notifiable_id' => $otherUser->id,
            'data' => json_encode(['message' => 'Other']),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->postJson('/api/notifications/read-all', [], $this->authHeader())->assertOk();

        // Other user's notification should still be unread
        $otherUnread = DB::table('notifications')
            ->where('notifiable_id', $otherUser->id)
            ->whereNull('read_at')
            ->count();
        $this->assertEquals(1, $otherUnread);
    }

    public function test_mark_all_as_read_succeeds_when_empty(): void
    {
        $response = $this->postJson('/api/notifications/read-all', [], $this->authHeader());

        $response->assertOk();
        $response->assertJson(['success' => true]);
    }

    public function test_mark_all_as_read_requires_auth(): void
    {
        $this->postJson('/api/notifications/read-all')->assertUnauthorized();
    }
}
