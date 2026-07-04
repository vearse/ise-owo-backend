<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\Admin;
use App\Models\ArtisanCertification;
use App\Services\Artisan\ArtisanTierSyncService;
use App\Services\Audit\AuditService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

final class CertificationVerificationService
{
    public function __construct(
        private ArtisanTierSyncService $tierSync,
        private AuditService $audit,
    ) {}

    public function pendingQueue(int $perPage): LengthAwarePaginator
    {
        return ArtisanCertification::query()
            ->with([
                'artisanProfile.user:id,name,phone,avatar',
                'artisanProfile.baseLga:id,name',
                'artisanService.service:id,name',
                'serviceCategory:id,name',
                'files',
            ])
            ->where('verification_status', 'unverified')
            ->orderBy('created_at')
            ->paginate($perPage);
    }

    public function approve(ArtisanCertification $cert, Admin $admin): ArtisanCertification
    {
        if ($cert->verification_status === 'verified') {
            return $cert;
        }

        $cert->forceFill([
            'verification_status' => 'verified',
            'rejection_reason' => null,
            'is_visible' => true,
        ])->save();

        $profile = $cert->artisanProfile;
        if ($profile !== null) {
            $this->tierSync->syncTierFromGrowthRules($profile);
        }

        $this->audit->log(
            action: 'certification.approved',
            auditable: $cert,
            actor: $admin,
        );

        return $cert->fresh([
            'artisanProfile.user',
            'artisanService.service',
            'serviceCategory',
            'files',
        ]);
    }

    public function reject(ArtisanCertification $cert, Admin $admin, string $reason): ArtisanCertification
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages([
                'rejection_reason' => ['A rejection reason is required.'],
            ]);
        }

        $cert->forceFill([
            'verification_status' => 'rejected',
            'rejection_reason' => $reason,
            'is_visible' => false,
        ])->save();

        $this->audit->log(
            action: 'certification.rejected',
            auditable: $cert,
            actor: $admin,
            metadata: ['reason' => $reason],
        );

        return $cert->fresh([
            'artisanProfile.user',
            'artisanService.service',
            'serviceCategory',
            'files',
        ]);
    }
}
