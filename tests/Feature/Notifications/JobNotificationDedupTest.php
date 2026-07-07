<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications;

use App\Notifications\Job\JobAcceptedByArtisanNotification;
use App\Notifications\Job\JobOnTheWayNotification;
use App\Services\Notifications\PersistInboxThenPushNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Bus;
use Tests\Support\SeedsChatConversation;
use Tests\TestCase;

class JobNotificationDedupTest extends TestCase
{
    use RefreshDatabase;
    use SeedsChatConversation;

    public function test_unread_job_inbox_row_is_updated_not_duplicated_on_status_change(): void
    {
        Bus::fake();

        $data = $this->seedAcceptedJobWithConversation();
        $customer = $data['customer'];
        $job = $data['job'];

        PersistInboxThenPushNotifier::send($customer, new JobAcceptedByArtisanNotification($job));
        PersistInboxThenPushNotifier::send($customer, new JobOnTheWayNotification($job->fresh()));

        $this->assertSame(
            1,
            DatabaseNotification::query()
                ->where('notifiable_id', $customer->id)
                ->where('type', 'like', 'App\\Notifications\\Job\\%')
                ->count(),
        );

        $row = $customer->fresh()->unreadNotifications()->first();
        $this->assertInstanceOf(DatabaseNotification::class, $row);
        $payload = $row->data;
        $this->assertIsArray($payload);
        $this->assertSame('job_on_the_way', $payload['kind'] ?? null);
        $this->assertSame($job->uuid, $payload['job_uuid'] ?? null);
        $this->assertSame(JobOnTheWayNotification::class, $row->type);
    }
}
