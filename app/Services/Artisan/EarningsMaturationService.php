<?php

namespace App\Services\Artisan;

use App\Enums\WalletTransactionType;
use App\Models\ArtisanEarning;
use App\Notifications\Payments\EarningCreditedNotification;
use App\Services\Notifications\PersistInboxThenPushNotifier;
use App\Services\Wallet\WalletLedgerService;
use App\Services\Wallet\WalletProvisioner;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class EarningsMaturationService
{
    public function __construct(
        private WalletProvisioner $wallets,
        private WalletLedgerService $ledger,
    ) {}

    public function processDue(): int
    {
        $processed = 0;

        ArtisanEarning::query()
            ->where('status', 'pending')
            ->whereNotNull('available_at')
            ->where('available_at', '<=', now())
            ->orderBy('id')
            ->chunkById(50, function ($rows) use (&$processed): void {
                foreach ($rows as $earning) {
                    try {
                        if ($this->matureOne($earning)) {
                            $processed++;
                        }
                    } catch (\Throwable $e) {
                        Log::error('Earnings maturation failed', [
                            'earning_id' => $earning->id,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            });

        return $processed;
    }

    public function matureOne(ArtisanEarning $earning): bool
    {
        return DB::transaction(function () use ($earning): bool {
            $locked = ArtisanEarning::query()->whereKey($earning->id)->lockForUpdate()->first();
            if (! $locked || $locked->status !== 'pending') {
                return false;
            }

            if ($locked->available_at && $locked->available_at->isFuture()) {
                return false;
            }

            $profile = $locked->artisanProfile()->with('user')->first();
            if (! $profile?->user) {
                return false;
            }

            $netKobo = Money::ngnToKobo((float) $locked->net_amount);
            if ($netKobo <= 0) {
                $locked->update(['status' => 'available', 'available_at' => $locked->available_at ?? now()]);

                return true;
            }

            $wallet = $this->wallets->forUser($profile->user);
            $this->ledger->creditAvailable(
                wallet: $wallet,
                amountKobo: $netKobo,
                type: WalletTransactionType::EarningCredit,
                reference: $locked,
                idempotencyKey: 'earning:mature:'.$locked->id,
                metadata: [
                    'job_id' => $locked->job_id,
                    'earning_id' => $locked->id,
                ],
            );

            $locked->update([
                'status' => 'available',
                'available_at' => $locked->available_at ?? now(),
            ]);

            PersistInboxThenPushNotifier::send(
                $profile->user,
                new EarningCreditedNotification($locked, $netKobo),
            );

            return true;
        });
    }
}
