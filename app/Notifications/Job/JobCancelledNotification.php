<?php

namespace App\Notifications\Job;

use App\Enums\CancellationParty;
use App\Enums\UserType;
use App\Models\Job;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class JobCancelledNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Job $job,
        public CancellationParty $cancelledBy,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'expo'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return $this->payloadFor($notifiable);
    }

    /**
     * @return array{title: string, body: string, data: array<string, mixed>}
     */
    public function toExpo(object $notifiable): array
    {
        $p = $this->payloadFor($notifiable);

        return [
            'title' => $p['title'],
            'body' => $p['body'],
            'data' => $p,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function payloadFor(object $notifiable): array
    {
        $title = 'Booking cancelled';

        $body = match ($this->cancelledBy) {
            CancellationParty::Artisan => 'The artisan cancelled this booking.',
            CancellationParty::Customer => 'The customer cancelled this booking.',
            default => 'This booking was cancelled.',
        };

        $isArtisanRecipient = $notifiable instanceof User && $notifiable->user_type === UserType::Artisan;
        $deepLink = $isArtisanRecipient ? '/(artisan)/(tabs)/jobs' : '/(user)/(tabs)/book-service';

        return [
            'kind' => 'job_cancelled',
            'title' => $title,
            'body' => $body,
            'job_uuid' => $this->job->uuid,
            'deep_link' => $deepLink,
            'cancelled_by' => $this->cancelledBy->value,
        ];
    }
}
