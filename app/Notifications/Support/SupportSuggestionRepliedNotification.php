<?php

namespace App\Notifications\Support;

use App\Models\SupportSuggestion;
use App\Services\Support\SupportTicketAdminService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class SupportSuggestionRepliedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public SupportSuggestion $suggestion,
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
        $user = $notifiable instanceof \App\Models\User ? $notifiable : $this->suggestion->user;
        $prefix = SupportTicketAdminService::supportToolsDeepLinkPrefixStatic($user);
        $deepLink = $prefix.'/support-suggestion/'.$this->suggestion->uuid;

        return [
            'kind' => 'support_suggestion_replied',
            'title' => 'Suggestion feedback',
            'body' => 'We replied to your suggestion.',
            'support_suggestion_uuid' => $this->suggestion->uuid,
            'deep_link' => $deepLink,
        ];
    }
}
