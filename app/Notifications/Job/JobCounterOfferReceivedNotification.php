<?php

namespace App\Notifications\Job;

use App\Models\Job;
use App\Models\JobDispatch;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class JobCounterOfferReceivedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Job $job,
        public JobDispatch $dispatch,
        public User $artisan,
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
        return $this->payload();
    }

    /**
     * @return array{title: string, body: string, data: array<string, mixed>}
     */
    public function toExpo(object $notifiable): array
    {
        $p = $this->payload();

        return [
            'title' => $p['title'],
            'body' => $p['body'],
            'data' => $p,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        $this->job->loadMissing('service');
        $name = $this->artisan->name ?? 'An artisan';
        $price = $this->dispatch->offered_price !== null
            ? '₦'.number_format((float) $this->dispatch->offered_price, 0)
            : 'a new price';

        return [
            'kind' => 'job_counter_offer_received',
            'title' => 'New counter offer',
            'body' => "{$name} sent a counter offer ({$price}). Open the app to compare.",
            'job_uuid' => $this->job->uuid,
            'dispatch_id' => $this->dispatch->id,
            'artisan_id' => $this->artisan->id,
            'offered_price' => $this->dispatch->offered_price !== null ? (string) $this->dispatch->offered_price : null,
            'deep_link' => '/(user)/job/'.$this->job->uuid,
        ];
    }
}
