<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationUnreadCountTest extends TestCase
{
    use RefreshDatabase;

    public function test_unread_count_endpoint(): void
    {
        Date::setTestNow('2026-02-01 12:00:00');

        $user = User::factory()->create();
        UserSetting::initializeUserDefaults($user->id);

        Sanctum::actingAs($user);

        $this->assertSame(0, $user->unreadNotifications()->count());

        $user->notifications()->create([
            'id' => 'a0000000-0000-0000-0000-000000000001',
            'type' => 'App\\Notifications\\Job\\JobAcceptedByArtisanNotification',
            'data' => ['kind' => 'job_accepted', 'title' => 'T', 'body' => 'B'],
        ]);
        $user->notifications()->create([
            'id' => 'a0000000-0000-0000-0000-000000000002',
            'type' => 'App\\Notifications\\Job\\JobOnTheWayNotification',
            'data' => ['kind' => 'job_on_the_way', 'title' => 'T', 'body' => 'B'],
        ]);

        $res = $this->getJson('/api/v1/notifications/unread-count');
        $res->assertOk()->assertJsonPath('data.count', 2);

        $n = $user->notifications()->first();
        $n?->markAsRead();

        $this->getJson('/api/v1/notifications/unread-count')->assertOk()->assertJsonPath('data.count', 1);
    }
}
