<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class ReEngagementNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 're_engagement',
            'title' => 'We miss you on Ise Owo',
            'body' => 'Open the app to browse jobs, manage your tools, or book a service.',
            'cta_screen' => 'Home',
        ];
    }
}
