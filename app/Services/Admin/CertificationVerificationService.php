<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\Admin;
use App\Models\ArtisanCertification;
use App\Notifications\CertificationNeedsReviewNotification;
use App\Services\Artisan\ArtisanTierSyncService;
use App\Services\Audit\AuditService;
use App\Services\Notifications\PersistInboxThenPushNotifier;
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

        if ($cert->verification_status !== 'unverified') {
            throw ValidationException::withMessages([
                'certification' => ['Only pending certifications can be approved.'],
            ]);
        }

        $cert->forceFill([
            'verification_status' => 'verified',
            'rejection_reason' => null,
            'admin_review_note' => null,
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
        if ($cert->verification_status !== 'unverified') {
            throw ValidationException::withMessages([
                'certification' => ['Only pending certifications can be rejected.'],
            ]);
        }

        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages([
                'rejection_reason' => ['A rejection reason is required.'],
            ]);
        }

        $cert->forceFill([
            'verification_status' => 'rejected',
            'rejection_reason' => $reason,
            'admin_review_note' => null,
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

    public function needReview(ArtisanCertification $cert, Admin $admin, string $note): ArtisanCertification
    {
        if ($cert->verification_status !== 'unverified') {
            throw ValidationException::withMessages([
                'certification' => ['Only pending certifications can be sent back for review.'],
            ]);
        }

        $note = trim($note);
        if ($note === '') {
            throw ValidationException::withMessages([
                'admin_review_note' => ['A note is required.'],
            ]);
        }
        if (mb_strlen($note) > 80) {
            throw ValidationException::withMessages([
                'admin_review_note' => ['Note must be 80 characters or less.'],
            ]);
        }

        $cert->forceFill([
            'verification_status' => 'need_review',
            'admin_review_note' => $note,
            'rejection_reason' => null,
            'is_visible' => false,
        ])->save();

        $user = $cert->artisanProfile?->user;
        if ($user) {
            PersistInboxThenPushNotifier::send(
                $user,
                new CertificationNeedsReviewNotification($cert, $note),
            );
        }

        $this->audit->log(
            action: 'certification.need_review',
            auditable: $cert,
            actor: $admin,
            metadata: ['note' => $note],
        );

        return $cert->fresh([
            'artisanProfile.user',
            'artisanService.service',
            'serviceCategory',
            'files',
        ]);
    }
}
