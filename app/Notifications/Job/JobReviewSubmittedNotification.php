<?php

namespace App\Notifications\Job;

use App\Models\Job;
use App\Models\JobReview;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class JobReviewSubmittedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Job $job,
        public JobReview $review,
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
        $this->job->loadMissing('customer');
        $name = $this->job->customer?->name ?? 'A customer';
        $stars = (int) $this->review->rating;

        return [
            'kind' => 'job_review_submitted',
            'title' => 'New review',
            'body' => "{$name} left a {$stars}-star review on a completed job.",
            'job_uuid' => $this->job->uuid,
            'deep_link' => '/(artisan)/(tabs)/jobs',
            'review_id' => $this->review->id,
            'rating' => $this->review->rating,
        ];
    }
}
