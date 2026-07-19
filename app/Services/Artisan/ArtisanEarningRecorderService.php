<?php

namespace App\Services\Artisan;

use App\Enums\JobPaymentMethod;
use App\Models\ArtisanEarning;
use App\Models\ArtisanProfile;
use App\Models\Job;
use App\Services\Payments\FeeQuoteService;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ArtisanEarningRecorderService
{
    public function __construct(
        private FeeQuoteService $fees,
    ) {}

    /**
     * Create a ledger row for a completed job (idempotent by job_id).
     */
    public function recordForCompletedJob(Job $job): void
    {
        if (! $job->artisan_id) {
            return;
        }

        $profile = ArtisanProfile::query()->where('user_id', $job->artisan_id)->first();
        if (! $profile) {
            Log::warning('Completed job has artisan_id but no artisan profile', [
                'job_id' => $job->id,
                'artisan_user_id' => $job->artisan_id,
            ]);

            return;
        }

        $gross = $this->resolveGrossAmount($job);
        if ($gross <= 0) {
            Log::info('Skipping artisan earning: no positive gross amount on job', ['job_id' => $job->id]);

            return;
        }

        $job->loadMissing('jobPayment');
        $payment = $job->jobPayment;
        if ($payment && $payment->platform_fee_kobo !== null) {
            $platformFee = Money::koboToNgn((int) $payment->platform_fee_kobo);
        } else {
            $quote = $this->fees->quoteFromServiceAmountNgn($gross);
            $platformFee = Money::koboToNgn((int) $quote['platform_fee_kobo']);
        }
        $platformFee = max(0.0, round($platformFee, 2));
        $net = round($gross - $platformFee, 2);

        $availableAt = $this->resolveAvailableAt();

        $paymentMethod = $job->jobPayment?->payment_method;
        $isWallet = $paymentMethod === JobPaymentMethod::Wallet;

        // Cash is the default offline path — no wallet maturation / pending hold.
        // Only wallet jobs enter the pending → available → wallet credit pipeline.
        if (! $isWallet) {
            ArtisanEarning::query()->firstOrCreate(
                ['job_id' => $job->id],
                [
                    'artisan_profile_id' => $profile->id,
                    'gross_amount' => $gross,
                    'platform_fee' => $platformFee,
                    'net_amount' => $net,
                    'status' => 'paid_out',
                    'available_at' => now(),
                    'paid_out_at' => now(),
                ]
            );

            return;
        }

        ArtisanEarning::query()->firstOrCreate(
            ['job_id' => $job->id],
            [
                'artisan_profile_id' => $profile->id,
                'gross_amount' => $gross,
                'platform_fee' => $platformFee,
                'net_amount' => $net,
                'status' => 'pending',
                'available_at' => $availableAt,
            ]
        );
    }

    private function resolveAvailableAt(): Carbon
    {
        $hours = config('payments.earning_maturation_hours');
        if ($hours !== null && (int) $hours > 0) {
            return now()->addHours((int) $hours);
        }

        $days = max(0, (int) config('payments.earning_maturation_days', 7));

        return now()->addDays($days);
    }

    private function resolveGrossAmount(Job $job): float
    {
        $job->loadMissing('jobPayment');
        $payment = $job->jobPayment;
        if (
            $payment
            && $payment->payment_method === JobPaymentMethod::Wallet
            && (int) $payment->service_amount_kobo > 0
        ) {
            return Money::koboToNgn((int) $payment->service_amount_kobo);
        }

        foreach (['agreed_price', 'offered_price', 'suggested_price'] as $attr) {
            $v = $job->getAttribute($attr);
            if ($v !== null && $v !== '') {
                return max(0.0, (float) $v);
            }
        }

        return 0.0;
    }
}
