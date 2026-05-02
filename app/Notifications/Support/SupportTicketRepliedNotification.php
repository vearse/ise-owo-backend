<?php

namespace App\Notifications\Support;

use App\Models\SupportTicket;
use App\Services\Support\SupportTicketAdminService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class SupportTicketRepliedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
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
        $prefix = SupportTicketAdminService::supportToolsDeepLinkPrefixStatic($notifiable instanceof \App\Models\User ? $notifiable : $this->ticket->user);
        $deepLink = $prefix.'/support-ticket/'.$this->ticket->uuid;

        return [
            'kind' => 'support_ticket_replied',
            'title' => 'Support update',
            'body' => 'You have a new reply to your support request.',
            'support_ticket_uuid' => $this->ticket->uuid,
            'deep_link' => $deepLink,
        ];
    }
}
