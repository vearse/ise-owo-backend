<?php

declare(strict_types=1);

namespace App\Notifications\PreBooking;

use App\Models\PreBookingInquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class PreBookingExpiryNudgeNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public PreBookingInquiry $inquiry,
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
        return [
            'kind' => 'pre_booking_expiry_nudge',
            'title' => 'Conversation expires soon',
            'body' => 'Book to continue chatting with this artisan.',
            'inquiry_uuid' => $this->inquiry->uuid,
            'expires_at' => $this->inquiry->expires_at?->toIso8601String(),
        ];
    }
}
