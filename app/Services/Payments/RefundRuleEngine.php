<?php

namespace App\Services\Payments;

use App\Data\Payments\CancellationContext;
use App\Data\Payments\RefundQuote;
use App\Enums\CancellationParty;
use App\Enums\RefundRule;

class RefundRuleEngine
{
    public function evaluate(CancellationContext $ctx): RefundQuote
    {
        if (! $ctx->hasEscrowHold && $ctx->heldKobo <= 0) {
            return $this->noPaymentRule($ctx);
        }

        return match ($ctx->party) {
            CancellationParty::Artisan => $this->artisanCancel($ctx),
            CancellationParty::Admin, CancellationParty::System => $this->dispatchTimeout($ctx),
            CancellationParty::Customer => $this->customerCancel($ctx),
        };
    }

    private function noPaymentRule(CancellationContext $ctx): RefundQuote
    {
        $strikeDelta = $ctx->party === CancellationParty::Artisan ? 1 : 0;

        return new RefundQuote(
            ruleApplied: RefundRule::NoPayment,
            explanation: 'No payment hold on this booking; no refund movement required.',
            customerRefundKobo: 0,
            bookingFeeForfeitedKobo: 0,
            artisanCompensationKobo: 0,
            platformCreditKobo: 0,
            strikeDelta: $strikeDelta,
        );
    }

    private function artisanCancel(CancellationContext $ctx): RefundQuote
    {
        return new RefundQuote(
            ruleApplied: RefundRule::ArtisanCancel,
            explanation: 'Artisan cancelled: customer receives full refund; artisan receives a strike and timed suspension.',
            customerRefundKobo: $ctx->heldKobo,
            bookingFeeForfeitedKobo: 0,
            artisanCompensationKobo: 0,
            platformCreditKobo: 0,
            strikeDelta: 1,
        );
    }

    private function dispatchTimeout(CancellationContext $ctx): RefundQuote
    {
        return new RefundQuote(
            ruleApplied: RefundRule::DispatchTimeout,
            explanation: 'Dispatch timed out or admin cancelled: customer receives full refund.',
            customerRefundKobo: $ctx->heldKobo,
            bookingFeeForfeitedKobo: 0,
            artisanCompensationKobo: 0,
            platformCreditKobo: 0,
            strikeDelta: 0,
        );
    }

    private function customerCancel(CancellationContext $ctx): RefundQuote
    {
        if (! $ctx->artisanAccepted) {
            return new RefundQuote(
                ruleApplied: RefundRule::FullRefund,
                explanation: 'Cancelled before an artisan accepted your booking: full booking fee refund.',
                customerRefundKobo: $ctx->heldKobo,
                bookingFeeForfeitedKobo: 0,
                artisanCompensationKobo: 0,
                platformCreditKobo: 0,
                strikeDelta: 0,
            );
        }

        if ($ctx->artisanArrived) {
            return $this->postArrivalCancel($ctx);
        }

        $noticeHours = (int) config('cancellation_refunds.cancel_notice_hours', 6);
        $hoursBefore = $this->hoursBeforeScheduled($ctx);

        if ($hoursBefore !== null && $hoursBefore >= $noticeHours) {
            return $this->fullRefund($ctx);
        }

        return $this->lateCancel($ctx);
    }

    private function fullRefund(CancellationContext $ctx): RefundQuote
    {
        return new RefundQuote(
            ruleApplied: RefundRule::FullRefund,
            explanation: sprintf('Cancelled at least %d hours before the job: full refund.', (int) config('cancellation_refunds.cancel_notice_hours', 6)),
            customerRefundKobo: $ctx->heldKobo,
            bookingFeeForfeitedKobo: 0,
            artisanCompensationKobo: 0,
            platformCreditKobo: 0,
            strikeDelta: 0,
        );
    }

    private function lateCancel(CancellationContext $ctx): RefundQuote
    {
        $bookingFeePercent = (float) config('cancellation_refunds.booking_fee_percent', 2.5);
        $compPercent = (float) config('cancellation_refunds.late_cancel_artisan_comp_percent', 5.0);

        $forfeited = (int) round($ctx->serviceAmountKobo * $bookingFeePercent / 100);
        $forfeited = min($forfeited, $ctx->heldKobo);
        $comp = (int) round($ctx->serviceAmountKobo * $compPercent / 100);
        $customerRefund = max(0, $ctx->heldKobo - $forfeited);

        return new RefundQuote(
            ruleApplied: RefundRule::LateCancel,
            explanation: sprintf('Late cancellation: booking fee (%.1f%%) forfeited; artisan receives %.1f%% compensation.', $bookingFeePercent, $compPercent),
            customerRefundKobo: $customerRefund,
            bookingFeeForfeitedKobo: $forfeited,
            artisanCompensationKobo: $comp,
            platformCreditKobo: 0,
            strikeDelta: 0,
        );
    }

    private function postArrivalCancel(CancellationContext $ctx): RefundQuote
    {
        $penaltyPercent = (float) config('cancellation_refunds.post_arrival_penalty_percent', 15.0);
        $penalty = (int) round($ctx->serviceAmountKobo * $penaltyPercent / 100);
        $penalty = min($penalty, $ctx->heldKobo);
        $customerRefund = max(0, $ctx->heldKobo - $penalty);

        return new RefundQuote(
            ruleApplied: RefundRule::PostArrivalCancel,
            explanation: sprintf('Cancelled after artisan arrived: %.1f%% penalty applied.', $penaltyPercent),
            customerRefundKobo: $customerRefund,
            bookingFeeForfeitedKobo: $penalty,
            artisanCompensationKobo: $penalty,
            platformCreditKobo: 0,
            strikeDelta: 0,
        );
    }

    public function evaluateNoShow(CancellationContext $ctx): RefundQuote
    {
        $credit = (int) config('cancellation_refunds.no_show_platform_credit_kobo', 50000);
        $held = $ctx->heldKobo;

        return new RefundQuote(
            ruleApplied: RefundRule::ArtisanNoShow,
            explanation: 'Artisan no-show: customer full refund plus platform credit.',
            customerRefundKobo: $held,
            bookingFeeForfeitedKobo: 0,
            artisanCompensationKobo: 0,
            platformCreditKobo: $credit,
            strikeDelta: 1,
        );
    }

    private function hoursBeforeScheduled(CancellationContext $ctx): ?float
    {
        if (! $ctx->scheduledAt || ! $ctx->cancelledAt) {
            return null;
        }

        return $ctx->cancelledAt->diffInMinutes($ctx->scheduledAt, false) / 60;
    }
}
