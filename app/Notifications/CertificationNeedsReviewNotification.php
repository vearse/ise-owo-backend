<?php

namespace App\Notifications;

use App\Models\ArtisanCertification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class CertificationNeedsReviewNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public ArtisanCertification $certification,
        public string $note,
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
        $payload = $this->payload();

        return [
            'title' => $payload['title'],
            'body' => $payload['body'],
            'data' => $payload,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return [
            'kind' => 'certification_needs_review',
            'audit_event' => 'certification.needs_review',
            'title' => 'Certification needs an update',
            'body' => $this->note,
            'certification_id' => $this->certification->id,
            'deep_link' => '/(artisan)/certification/edit/'.$this->certification->id,
        ];
    }
}
