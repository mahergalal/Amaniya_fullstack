<?php

namespace Tests\Feature;

use App\Models\User;
use App\Domain\Entities\Notification;
use App\Application\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RolesAndPermissionsSeeder']);
    }

    /** @test */
    public function authenticated_user_can_view_their_notifications()
    {
        $user = User::factory()->create(['role' => 'worker']);
        $user->assignRole('worker');
        
        Notification::factory()->count(3)->create(['user_id' => $user->id]);
        
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/notifications');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'notifications' => [
                        '*' => ['id', 'type', 'title', 'message', 'is_read', 'created_at']
                    ],
                    'pagination'
                ]
            ]);
    }

    /** @test */
    public function user_can_view_unread_notifications()
    {
        $user = User::factory()->create(['role' => 'worker']);
        $user->assignRole('worker');
        
        Notification::factory()->create(['user_id' => $user->id, 'is_read' => false]);
        Notification::factory()->create(['user_id' => $user->id, 'is_read' => true]);
        
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/notifications/unread');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => ['notifications', 'count']
            ]);

        $this->assertEquals(1, $response->json('data.count'));
    }

    /** @test */
    public function user_can_mark_notification_as_read()
    {
        $user = User::factory()->create(['role' => 'worker']);
        $user->assignRole('worker');
        
        $notification = Notification::factory()->create([
            'user_id' => $user->id,
            'is_read' => false
        ]);
        
        Sanctum::actingAs($user);

        $response = $this->patchJson("/api/v1/notifications/{$notification->id}/read");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => ['is_read' => true]
            ]);

        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'is_read' => true
        ]);
    }

    /** @test */
    public function user_can_mark_all_notifications_as_read()
    {
        $user = User::factory()->create(['role' => 'worker']);
        $user->assignRole('worker');
        
        Notification::factory()->count(3)->create([
            'user_id' => $user->id,
            'is_read' => false
        ]);
        
        Sanctum::actingAs($user);

        $response = $this->patchJson('/api/v1/notifications/mark-all-read');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => ['marked_count']
            ]);

        $this->assertEquals(3, $response->json('data.marked_count'));
    }

    /** @test */
    public function user_can_delete_their_notification()
    {
        $user = User::factory()->create(['role' => 'worker']);
        $user->assignRole('worker');
        
        $notification = Notification::factory()->create(['user_id' => $user->id]);
        
        Sanctum::actingAs($user);

        $response = $this->deleteJson("/api/v1/notifications/{$notification->id}");

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseMissing('notifications', ['id' => $notification->id]);
    }

    /** @test */
    public function user_cannot_access_other_users_notifications()
    {
        $user1 = User::factory()->create(['role' => 'worker']);
        $user2 = User::factory()->create(['role' => 'worker']);
        $user1->assignRole('worker');
        
        $notification = Notification::factory()->create(['user_id' => $user2->id]);
        
        Sanctum::actingAs($user1);

        $response = $this->getJson("/api/v1/notifications/{$notification->id}");

        $response->assertStatus(404);
    }

    /** @test */
    public function user_can_view_notification_statistics()
    {
        $user = User::factory()->create(['role' => 'worker']);
        $user->assignRole('worker');
        
        Notification::factory()->count(2)->create([
            'user_id' => $user->id,
            'is_read' => false
        ]);
        Notification::factory()->create([
            'user_id' => $user->id,
            'is_read' => true
        ]);
        
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/notifications/statistics');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'overview' => ['total', 'unread', 'read'],
                    'by_type'
                ]
            ]);

        $stats = $response->json('data.overview');
        $this->assertEquals(3, $stats['total']);
        $this->assertEquals(2, $stats['unread']);
        $this->assertEquals(1, $stats['read']);
    }

    /** @test */
    public function admin_can_send_maintenance_notification()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $admin->assignRole('admin');
        
        // Create some users to receive notifications
        User::factory()->count(3)->create(['role' => 'worker']);
        
        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/v1/notifications/maintenance', [
            'message' => 'System maintenance scheduled for tonight',
            'scheduled_time' => now()->addHours(12)->toISOString()
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => ['recipients_count']
            ]);

        $this->assertGreaterThan(0, $response->json('data.recipients_count'));
    }

    /** @test */
    public function worker_cannot_send_maintenance_notification()
    {
        $worker = User::factory()->create(['role' => 'worker']);
        $worker->assignRole('worker');
        
        Sanctum::actingAs($worker);

        $response = $this->postJson('/api/v1/notifications/maintenance', [
            'message' => 'Unauthorized maintenance message'
        ]);

        $response->assertStatus(403);
    }

    /** @test */
    public function admin_can_create_custom_notification()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $admin->assignRole('admin');
        
        $targetUser = User::factory()->create(['role' => 'worker']);
        
        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/v1/notifications', [
            'user_id' => $targetUser->id,
            'type' => 'custom',
            'title' => 'Custom Notification',
            'message' => 'This is a custom notification message',
            'data' => ['key' => 'value'],
            'action_url' => '/custom-action'
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => ['id', 'type', 'title', 'message']
            ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $targetUser->id,
            'type' => 'custom',
            'title' => 'Custom Notification'
        ]);
    }

    /** @test */
    public function unauthenticated_user_cannot_access_notifications()
    {
        $response = $this->getJson('/api/v1/notifications');
        $response->assertStatus(401);
    }

    /** @test */
    public function user_can_bulk_mark_notifications_as_read()
    {
        $user = User::factory()->create(['role' => 'worker']);
        $user->assignRole('worker');
        
        $notifications = Notification::factory()->count(3)->create([
            'user_id' => $user->id,
            'is_read' => false
        ]);
        
        $notificationIds = $notifications->pluck('id')->toArray();
        
        Sanctum::actingAs($user);

        $response = $this->patchJson('/api/v1/notifications/bulk/mark-read', [
            'notification_ids' => $notificationIds
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => ['marked_count']
            ]);

        $this->assertEquals(3, $response->json('data.marked_count'));
    }

    /** @test */
    public function user_can_bulk_delete_notifications()
    {
        $user = User::factory()->create(['role' => 'worker']);
        $user->assignRole('worker');
        
        $notifications = Notification::factory()->count(2)->create(['user_id' => $user->id]);
        $notificationIds = $notifications->pluck('id')->toArray();
        
        Sanctum::actingAs($user);

        $response = $this->deleteJson('/api/v1/notifications/bulk/delete', [
            'notification_ids' => $notificationIds
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => ['deleted_count']
            ]);

        foreach ($notificationIds as $id) {
            $this->assertDatabaseMissing('notifications', ['id' => $id]);
        }
    }
}