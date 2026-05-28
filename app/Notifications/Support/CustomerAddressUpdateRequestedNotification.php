<?php

namespace App\Notifications\Support;

use App\Models\Job;
use App\Models\SupportTicket;
use App\Services\Support\SupportTicketAdminService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class CustomerAddressUpdateRequestedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Job $job,
        public SupportTicket $ticket,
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
        return $this->payload($notifiable);
    }

    /**
     * @return array{title: string, body: string, data: array<string, mixed>}
     */
    public function toExpo(object $notifiable): array
    {
        $p = $this->payload($notifiable);

        return [
            'title' => $p['title'],
            'body' => $p['body'],
            'data' => $p,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(object $notifiable): array
    {
        $prefix = SupportTicketAdminService::supportToolsDeepLinkPrefixStatic(
            $notifiable instanceof \App\Models\User ? $notifiable : $this->job->customer
        );

        return [
            'kind' => 'customer_address_update_requested',
            'title' => 'Update saved address',
            'body' => 'Your artisan reported an address mismatch. Please update your Saved Address before the next visit.',
            'job_uuid' => $this->job->uuid,
            'support_ticket_uuid' => $this->ticket->uuid,
            'deep_link' => $prefix.'/support-ticket/'.$this->ticket->uuid,
        ];
    }
}

