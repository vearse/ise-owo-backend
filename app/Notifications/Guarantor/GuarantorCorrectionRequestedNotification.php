<?php

declare(strict_types=1);

namespace App\Notifications\Guarantor;

use App\Models\ArtisanGuarantor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

final class GuarantorCorrectionRequestedNotification extends Notification implements ShouldQueue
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
        $note = $this->guarantor->admin_review_note
            ? ' '.$this->guarantor->admin_review_note
            : '';

        return [
            'kind' => 'guarantor_correction_requested',
            'title' => 'Guarantor needs an update',
            'body' => 'Update details for '.$this->guarantor->full_name.'.'.$note,
            'guarantor_uuid' => $this->guarantor->uuid,
            'deep_link' => '/(artisan)/tools/guarantors',
        ];
    }
}
