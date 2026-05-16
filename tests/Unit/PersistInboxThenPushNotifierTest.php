<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\UserType;
use App\Models\ArtisanProfile;
use App\Models\User;
use App\Notifications\ArtisanProfileApprovedNotification;
use App\Notifications\ExpoOnlyQueuedNotification;
use App\Services\Notifications\PersistInboxThenPushNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class PersistInboxThenPushNotifierTest extends TestCase
{
    use RefreshDatabase;

    public function test_inbox_row_is_created_before_expo_job_is_queued(): void
    {
        Queue::fake();

        $user = User::factory()->create(['user_type' => UserType::Artisan]);
        $profile = ArtisanProfile::factory()->create(['user_id' => $user->id]);

        $this->assertSame(0, $user->notifications()->count());

        PersistInboxThenPushNotifier::send($user, new ArtisanProfileApprovedNotification($profile));

        $this->assertSame(1, $user->fresh()->notifications()->count());

        Queue::assertPushed(SendQueuedNotifications::class, function (SendQueuedNotifications $job): bool {
            if ($job->channels !== ['expo']) {
                return false;
            }

            return $job->notification instanceof ExpoOnlyQueuedNotification;
        });
    }
}
