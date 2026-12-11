<?php

use App\Enums\NotificationType;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('unauthenticated user is redirected when accessing notification center', function () {
    $response = $this->get('/dashboard/users-and-access/notifications');

    $response->assertRedirect('/login');
});

test('authenticated user can view notification center page', function () {
    $user = User::factory()->create();
    Notification::factory()->count(3)->create(['user_id' => $user->id]);

    $response = $this->withoutVite()->actingAs($user)->get('/dashboard/users-and-access/notifications');

    $response->assertStatus(200);
    $response->assertViewIs('pages.dashboard.users-and-access.users.notifications');
    $response->assertViewHas('notifications');
    $response->assertViewHas('unreadCount');
});

test('authenticated user can fetch notifications as JSON', function () {
    $user = User::factory()->create();
    Notification::factory()->count(2)->create([
        'user_id' => $user->id,
        'type' => NotificationType::SystemAlert,
        'title' => 'Server Maintenance',
    ]);

    $response = $this->actingAs($user)->getJson('/dashboard/users-and-access/notifications');

    $response->assertStatus(200);
    $response->assertJsonStructure([
        'notifications',
        'unreadCount',
        'hasMore',
    ]);
    expect(count($response->json('notifications')))->toBe(2);
});

test('user can mark their notification as read via JSON request', function () {
    $user = User::factory()->create();
    $notification = Notification::factory()->unread()->create(['user_id' => $user->id]);

    $response = $this->actingAs($user)->patchJson("/dashboard/users-and-access/notifications/{$notification->id}/read");

    $response->assertStatus(200);
    $response->assertJson([
        'success' => true,
    ]);

    expect($notification->fresh()->is_read)->toBeTrue();
    expect($notification->fresh()->read_at)->not->toBeNull();
});

test('user cannot mark another users notification as read', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $notification = Notification::factory()->unread()->create(['user_id' => $otherUser->id]);

    $response = $this->actingAs($user)->patchJson("/dashboard/users-and-access/notifications/{$notification->id}/read");

    $response->assertStatus(403);
    expect($notification->fresh()->is_read)->toBeFalse();
});

test('user can mark all their notifications as read', function () {
    $user = User::factory()->create();
    Notification::factory()->count(3)->unread()->create(['user_id' => $user->id]);

    $response = $this->actingAs($user)->postJson('/dashboard/users-and-access/notifications/mark-all-read');

    $response->assertStatus(200);
    $response->assertJson([
        'success' => true,
        'count' => 3,
    ]);

    expect($user->notifications()->where('is_read', false)->count())->toBe(0);
});

test('user can delete their notification', function () {
    $user = User::factory()->create();
    $notification = Notification::factory()->create(['user_id' => $user->id]);

    $response = $this->actingAs($user)->deleteJson("/dashboard/users-and-access/notifications/{$notification->id}");

    $response->assertStatus(200);
    $response->assertJson([
        'success' => true,
    ]);

    $this->assertDatabaseMissing('notifications', ['id' => $notification->id]);
});

test('user cannot delete another users notification', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $notification = Notification::factory()->create(['user_id' => $otherUser->id]);

    $response = $this->actingAs($user)->deleteJson("/dashboard/users-and-access/notifications/{$notification->id}");

    $response->assertStatus(403);
    $this->assertDatabaseHas('notifications', ['id' => $notification->id]);
});

test('user can clear all their notifications', function () {
    $user = User::factory()->create();
    Notification::factory()->count(4)->create(['user_id' => $user->id]);

    $response = $this->actingAs($user)->postJson('/dashboard/users-and-access/notifications/clear-all');

    $response->assertStatus(200);
    $response->assertJson([
        'success' => true,
        'count' => 4,
    ]);

    expect($user->notifications()->count())->toBe(0);
});

test('user can filter notifications by read status and type', function () {
    $user = User::factory()->create();

    Notification::factory()->unread()->create([
        'user_id' => $user->id,
        'type' => NotificationType::SlaWarning,
        'title' => 'Peringatan SLA #1',
    ]);
    Notification::factory()->read()->create([
        'user_id' => $user->id,
        'type' => NotificationType::SlaWarning,
        'title' => 'Peringatan SLA #2',
    ]);
    Notification::factory()->unread()->create([
        'user_id' => $user->id,
        'type' => NotificationType::NewAssignment,
        'title' => 'Penugasan Baru #1',
    ]);

    $unreadSla = $this->actingAs($user)->getJson('/dashboard/users-and-access/notifications?filter=unread&type=sla_warning');
    $unreadSla->assertStatus(200)
        ->assertJsonPath('unreadCount', 1)
        ->assertJsonPath('totalCount', 2);
    expect($unreadSla->json('notifications'))->toHaveCount(1)
        ->and($unreadSla->json('notifications.0.title'))->toBe('Peringatan SLA #1');

    $readAll = $this->actingAs($user)->getJson('/dashboard/users-and-access/notifications?filter=read');
    $readAll->assertStatus(200);
    expect($readAll->json('notifications'))->toHaveCount(1)
        ->and($readAll->json('notifications.0.title'))->toBe('Peringatan SLA #2');
});

test('mark as read and destroy return updated unread count without affecting other users', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $notif1 = Notification::factory()->unread()->create(['user_id' => $user->id]);
    $notif2 = Notification::factory()->unread()->create(['user_id' => $user->id]);
    $otherNotif = Notification::factory()->unread()->create(['user_id' => $otherUser->id]);

    $markResponse = $this->actingAs($user)->patchJson("/dashboard/users-and-access/notifications/{$notif1->id}/read");
    $markResponse->assertStatus(200)
        ->assertJson([
            'success' => true,
            'unreadCount' => 1,
            'totalCount' => 2,
        ]);

    $deleteResponse = $this->actingAs($user)->deleteJson("/dashboard/users-and-access/notifications/{$notif2->id}");
    $deleteResponse->assertStatus(200)
        ->assertJson([
            'success' => true,
            'unreadCount' => 0,
            'totalCount' => 1,
        ]);

    $this->assertDatabaseHas('notifications', ['id' => $otherNotif->id, 'is_read' => false]);
});

test('clear all only deletes authenticated users notifications and inactive users are forbidden', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $inactiveUser = User::factory()->create(['is_active' => false]);

    Notification::factory()->count(2)->create(['user_id' => $user->id]);
    $otherNotif = Notification::factory()->create(['user_id' => $otherUser->id]);

    $this->actingAs($user)
        ->postJson('/dashboard/users-and-access/notifications/clear-all')
        ->assertStatus(200)
        ->assertJson([
            'success' => true,
            'unreadCount' => 0,
            'totalCount' => 0,
        ]);

    $this->assertDatabaseHas('notifications', ['id' => $otherNotif->id]);

    $this->actingAs($inactiveUser)
        ->postJson('/dashboard/users-and-access/notifications/mark-all-read')
        ->assertStatus(403);

    $this->actingAs($inactiveUser)
        ->postJson('/dashboard/users-and-access/notifications/clear-all')
        ->assertStatus(403);
});
