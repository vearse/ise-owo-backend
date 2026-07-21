<?php

namespace App\Notifications\Payments;

use App\Data\Payments\RefundQuote;
use App\Models\Job;
use App\Models\RefundRecord;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class RefundProcessedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Job $job,
        public RefundQuote $quote,
        public RefundRecord $record,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'expo'];
    }

    public function toDatabase(object $notifiable): array
    {
        return $this->payload();
    }

    public function toExpo(object $notifiable): array
    {
        $p = $this->payload();

        return ['title' => $p['title'], 'body' => $p['body'], 'data' => $p];
    }

    private function payload(): array
    {
        $amount = number_format($this->quote->customerRefundKobo / 100, 0);

        return [
            'kind' => 'refund_processed',
            'title' => 'Refund processed',
            'body' => sprintf('₦%s refunded for your cancelled booking.', $amount),
            'job_uuid' => $this->job->uuid,
            'rule_applied' => $this->quote->ruleApplied->value,
            'amount_kobo' => $this->quote->customerRefundKobo,
            'deep_link' => '/(user)/job/'.$this->job->uuid,
        ];
    }
}
