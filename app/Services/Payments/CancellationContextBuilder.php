<?php

namespace App\Services\Payments;

use App\Data\Payments\CancellationContext;
use App\Enums\CancellationParty;
use App\Enums\JobEscrowStatus;
use App\Enums\JobEventName;
use App\Enums\JobStatus;
use App\Models\Job;
use App\Models\JobDispute;
use App\Models\JobEvent;
use App\Models\JobPayment;
use Carbon\Carbon;

class CancellationContextBuilder
{
    public function build(Job $job, CancellationParty $party, ?Carbon $cancelledAt = null): CancellationContext
    {
        $cancelledAt ??= now();

        $payment = JobPayment::query()->where('job_id', $job->id)->first();
        $hasHold = $payment && in_array($payment->escrow_status, [
            JobEscrowStatus::DepositHeld,
            JobEscrowStatus::Captured,
            JobEscrowStatus::Disputed,
        ], true);

        $heldKobo = $hasHold ? (int) ($payment->deposit_held_kobo ?? 0) : 0;
        $serviceKobo = $hasHold ? (int) ($payment->service_amount_kobo ?? 0) : 0;
        $bookingFeeKobo = $hasHold ? (int) ($payment->booking_fee_kobo ?? 0) : 0;

        if ($serviceKobo <= 0) {
            $amountNgn = (float) ($job->agreed_price ?? $job->offered_price ?? 0);
            $serviceKobo = (int) round($amountNgn * 100);
            $bookingFeePercent = (float) config('cancellation_refunds.booking_fee_percent', 2.5);
            $bookingFeeKobo = (int) round($serviceKobo * $bookingFeePercent / 100);
        }

        $artisanArrived = in_array($job->status, [
            JobStatus::ArtisanArrived,
            JobStatus::InProgress,
        ], true) || JobEvent::query()
            ->where('job_id', $job->id)
            ->where('event', JobEventName::ArtisanArrived->value)
            ->exists();

        $artisanAccepted = $job->artisan_id !== null
            && ! in_array($job->status, [JobStatus::Pending, JobStatus::Dispatching], true);

        $hasOpenDispute = JobDispute::query()
            ->where('job_id', $job->id)
            ->openOrInReview()
            ->exists();

        return new CancellationContext(
            party: $party,
            hasEscrowHold: $hasHold && $heldKobo > 0,
            heldKobo: $heldKobo,
            serviceAmountKobo: $serviceKobo,
            bookingFeeKobo: $bookingFeeKobo,
            scheduledAt: $job->scheduled_at,
            cancelledAt: $cancelledAt,
            artisanArrived: $artisanArrived,
            hasOpenDispute: $hasOpenDispute,
            artisanAccepted: $artisanAccepted,
        );
    }
}
