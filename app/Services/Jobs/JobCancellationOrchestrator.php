<?php

namespace App\Services\Jobs;

use App\Enums\CancellationParty;
use App\Enums\CancellationReasonCode;
use App\Data\Payments\RefundQuote;
use App\Models\Job;
use App\Models\RefundRecord;
use App\Models\User;
use App\Services\Payments\CancellationContextBuilder;
use App\Services\Payments\RefundExecutor;
use App\Services\Payments\RefundRuleEngine;
use Illuminate\Support\Str;

class JobCancellationOrchestrator
{
    public function __construct(
        private JobBookingService $bookings,
        private CancellationContextBuilder $contextBuilder,
        private RefundRuleEngine $ruleEngine,
        private RefundExecutor $refundExecutor,
    ) {}

    public function quote(Job $job, CancellationParty $party): RefundQuote
    {
        $ctx = $this->contextBuilder->build($job, $party);

        if ($party === CancellationParty::Admin && $job->status->value === 'dispatching') {
            return $this->ruleEngine->evaluate(
                $this->contextBuilder->build($job, CancellationParty::System),
            );
        }

        return $this->ruleEngine->evaluate($ctx);
    }

    /**
     * @return array{job: Job, quote: RefundQuote, refund_record: RefundRecord|null}
     */
    public function cancel(
        Job $job,
        ?User $actor,
        CancellationReasonCode $reasonCode,
        ?string $note,
        CancellationParty $party,
        bool $asAdmin = false,
    ): array {
        $ctx = $this->contextBuilder->build($job, $party);
        $quote = $this->ruleEngine->evaluate($ctx);

        if ($party === CancellationParty::Admin && $reasonCode === CancellationReasonCode::DispatchTimeout) {
            $quote = $this->ruleEngine->evaluate(
                $this->contextBuilder->build($job, CancellationParty::System),
            );
        }

        $cancelEventId = (string) Str::uuid();

        $cancelled = $this->bookings->cancel(
            job: $job,
            actor: $actor,
            reasonCode: $reasonCode,
            note: $note,
            party: $party,
            asAdmin: $asAdmin,
        );

        $result = $this->refundExecutor->execute($cancelled, $quote, $cancelEventId, $actor);

        return [
            'job' => $cancelled,
            'quote' => $quote,
            'refund_record' => $result['refund_record'],
        ];
    }
}
