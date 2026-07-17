<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class AddressVerificationNeedsReviewNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $message,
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
            'kind' => 'address_verification_needs_review',
            'audit_event' => 'user_location.address_needs_review',
            'title' => 'Address verification needs attention',
            'body' => $this->message,
            'deep_link' => '/(profile)/(tabs)/profile',
        ];
    }
}
