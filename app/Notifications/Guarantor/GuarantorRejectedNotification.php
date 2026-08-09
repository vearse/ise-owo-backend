<?php

declare(strict_types=1);

namespace App\Notifications\Guarantor;

use App\Models\ArtisanGuarantor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

final class GuarantorRejectedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public ArtisanGuarantor $guarantor) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database', 'expo'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        return $this->payload();
    }

    /** @return array{title: string, body: string, data: array<string, mixed>} */
    public function toExpo(object $notifiable): array
    {
        $payload = $this->payload();

        return ['title' => $payload['title'], 'body' => $payload['body'], 'data' => $payload];
    }

    /** @return array<string, mixed> */
    private function payload(): array
    {
        $reason = $this->guarantor->rejection_reason
            ? ' Reason: '.$this->guarantor->rejection_reason
            : '';

        return [
            'kind' => 'guarantor_rejected',
            'title' => 'Guarantor rejected',
            'body' => $this->guarantor->full_name.' was rejected. Replace them to continue.'.$reason,
            'guarantor_uuid' => $this->guarantor->uuid,
            'deep_link' => '/(artisan)/tools/guarantors',
        ];
    }
}
