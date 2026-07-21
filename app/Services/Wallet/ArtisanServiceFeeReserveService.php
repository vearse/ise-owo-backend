<?php

namespace App\Services\Wallet;

use App\Enums\WalletTransactionType;
use App\Models\ArtisanProfile;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Artisan\ArtisanCashLimitService;
use Illuminate\Support\Facades\DB;

class ArtisanServiceFeeReserveService
{
    public function __construct(
        private WalletProvisioner $provisioner,
        private ArtisanCashLimitService $cashLimit,
        private WalletLedgerService $ledger,
    ) {}

    public function syncForUser(User $user): void
    {
        $profile = $user->artisanProfile;
        if (! $profile instanceof ArtisanProfile) {
            return;
        }

        $wallet = $this->provisioner->forUser($user);
        $this->syncForProfile($profile, $wallet);
    }

    public function syncForProfile(ArtisanProfile $profile, Wallet $wallet): void
    {
        $status = $this->cashLimit->status($profile, includeJobs: false);
        $payableKobo = (int) ($status['settlement_payable_kobo'] ?? 0);

        DB::transaction(function () use ($wallet, $profile, $payableKobo): void {
            $locked = Wallet::query()->whereKey($wallet->id)->lockForUpdate()->firstOrFail();
            $currentReserved = (int) $locked->service_fee_reserved_kobo;
            $targetReserved = min($payableKobo, $locked->available_kobo + $currentReserved);
            $delta = $targetReserved - $currentReserved;

            if ($delta > 0) {
                if ($locked->available_kobo < $delta) {
                    return;
                }

                $this->ledger->moveToEscrow(
                    wallet: $locked,
                    amountKobo: $delta,
                    type: WalletTransactionType::EscrowHold,
                    reference: $profile,
                    idempotencyKey: "service-fee-reserve:{$profile->id}:{$targetReserved}",
                    metadata: [
                        'payment_protection' => true,
                        'protection_kind' => 'platform_service_fee',
                        'artisan_profile_id' => $profile->id,
                        'settlement_payable_kobo' => $payableKobo,
                        'label' => 'Platform service fee — payment protection',
                    ],
                );
                $locked->refresh();
                $locked->service_fee_reserved_kobo = $targetReserved;
                $locked->save();
            } elseif ($delta < 0) {
                $release = -$delta;
                if ($locked->escrow_kobo < $release || $locked->service_fee_reserved_kobo < $release) {
                    return;
                }

                $this->ledger->refundEscrowToAvailable(
                    wallet: $locked,
                    amountKobo: $release,
                    type: WalletTransactionType::EscrowRelease,
                    reference: $profile,
                    idempotencyKey: "service-fee-reserve-release:{$profile->id}:{$targetReserved}",
                    metadata: [
                        'payment_protection' => true,
                        'protection_kind' => 'platform_service_fee',
                        'artisan_profile_id' => $profile->id,
                        'label' => 'Platform service fee reserve released',
                    ],
                );
                $locked->refresh();
                $locked->service_fee_reserved_kobo = $targetReserved;
                $locked->save();
            }
        });
    }

    public function releaseAllForSettlement(Wallet $wallet, ArtisanProfile $profile): void
    {
        DB::transaction(function () use ($wallet, $profile): void {
            $locked = Wallet::query()->whereKey($wallet->id)->lockForUpdate()->firstOrFail();
            $reserved = (int) $locked->service_fee_reserved_kobo;
            if ($reserved <= 0) {
                return;
            }

            if ($locked->escrow_kobo < $reserved) {
                throw ValidationException::withMessages([
                    'wallet' => ['Insufficient payment protection balance for settlement.'],
                ]);
            }

            $this->ledger->refundEscrowToAvailable(
                wallet: $locked,
                amountKobo: $reserved,
                type: WalletTransactionType::EscrowRelease,
                reference: $profile,
                idempotencyKey: "service-fee-settle-release:{$profile->id}:{$reserved}",
                metadata: [
                    'payment_protection' => true,
                    'protection_kind' => 'platform_service_fee',
                    'artisan_profile_id' => $profile->id,
                    'label' => 'Service fee reserve released for settlement',
                ],
            );
            $locked->service_fee_reserved_kobo = 0;
            $locked->save();
        });
    }
}
