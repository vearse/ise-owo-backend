<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Enums\ArtisanGuarantorStatus;
use App\Enums\ArtisanGuarantorType;
use App\Models\Admin;
use App\Models\ArtisanGuarantor;
use App\Services\Artisan\ArtisanGuarantorService;
use App\Services\Audit\AuditService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

final class GuarantorVerificationService
{
    public function __construct(
        private ArtisanGuarantorService $guarantors,
        private AuditService $audit,
    ) {}

    /**
     * @param  array{status?: string|null, guarantor_type?: string|null, artisan?: string|null, search?: string|null, date_from?: string|null, date_to?: string|null, per_page?: int}  $filters
     */
    public function queue(array $filters): LengthAwarePaginator
    {
        $perPage = max(10, min(80, (int) ($filters['per_page'] ?? 25)));

        $q = ArtisanGuarantor::query()
            ->with([
                'artisanProfile.user:id,name,phone,email,username,avatar',
                'artisanProfile.preferredCatalogService:id,name',
                'artisanProfile.services' => fn ($s) => $s->where('status', 'active')->with('service:id,name'),
                'reviewer:id,name,email',
                'linkedUser:id,name,phone',
            ])
            ->whereNull('replaced_by_id');

        $status = $filters['status'] ?? 'pending_review';
        if ($status && $status !== 'all') {
            if ($status === 'action_required') {
                $q->whereIn('status', [
                    ArtisanGuarantorStatus::Rejected->value,
                    ArtisanGuarantorStatus::CorrectionRequested->value,
                ]);
            } else {
                $q->where('status', $status);
            }
        }

        if (! empty($filters['guarantor_type'])) {
            $q->where('guarantor_type', $filters['guarantor_type']);
        }

        if (! empty($filters['artisan'])) {
            $artisan = trim((string) $filters['artisan']);
            $q->whereHas('artisanProfile.user', function ($uq) use ($artisan): void {
                $uq->where('name', 'like', "%{$artisan}%")
                    ->orWhere('username', 'like', "%{$artisan}%")
                    ->orWhere('phone', 'like', "%{$artisan}%");
            });
        }

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $q->where(function ($inner) use ($search): void {
                $inner->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhereRaw("concat(first_name, ' ', last_name) like ?", ["%{$search}%"])
                    ->orWhere('phone_e164', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhereHas('artisanProfile.user', function ($uq) use ($search): void {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        if (! empty($filters['date_from'])) {
            $q->whereDate('created_at', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $q->whereDate('created_at', '<=', $filters['date_to']);
        }

        return $q->orderByDesc('id')->paginate($perPage)->withQueryString();
    }

    /**
     * @return array<string, mixed>
     */
    public function toQueueRow(ArtisanGuarantor $g): array
    {
        $profile = $g->artisanProfile;

        return [
            'id' => $g->id,
            'uuid' => $g->uuid,
            'first_name' => $g->first_name,
            'last_name' => $g->last_name,
            'full_name' => $g->full_name,
            'guarantor_type' => $g->guarantor_type->value,
            'guarantor_type_label' => $g->guarantor_type->label(),
            'phone' => $g->phone_e164,
            'email' => $g->email,
            'status' => $g->status->value,
            'status_label' => $g->status->label(),
            'submitted_at' => $g->created_at?->toIso8601String(),
            'guarantor_confirmed_at' => $g->guarantor_confirmed_at?->toIso8601String(),
            'guarantor_declined' => (bool) $g->guarantor_declined,
            'reviewed_by' => $g->reviewer?->name,
            'reviewed_at' => $g->reviewed_at?->toIso8601String(),
            'artisan' => [
                'profile_id' => $profile?->id,
                'name' => $profile?->user?->name,
                'username' => $profile?->user?->username,
                'tier' => $profile?->tier,
                'profile_status' => $profile?->profile_status,
                'guarantor_verification_status' => $profile?->guarantor_verification_status,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDetail(ArtisanGuarantor $g): array
    {
        $g->loadMissing([
            'artisanProfile.user.kyc',
            'artisanProfile.preferredCatalogService',
            'artisanProfile.services.service',
            'reviewer',
            'linkedUser',
        ]);
        $profile = $g->artisanProfile;
        $user = $profile?->user;

        return [
            'guarantor' => [
                'id' => $g->id,
                'uuid' => $g->uuid,
                'first_name' => $g->first_name,
                'last_name' => $g->last_name,
                'phone' => $g->phone_e164,
                'email' => $g->email,
                'guarantor_type' => $g->guarantor_type->value,
                'guarantor_type_label' => $g->guarantor_type->label(),
                'relationship_note' => $g->relationship_note,
                'status' => $g->status->value,
                'status_label' => $g->status->label(),
                'rejection_reason' => $g->rejection_reason,
                'admin_review_note' => $g->admin_review_note,
                'submitted_at' => $g->created_at?->toIso8601String(),
                'contacted_at' => $g->contacted_at?->toIso8601String(),
                'guarantor_confirmed_at' => $g->guarantor_confirmed_at?->toIso8601String(),
                'guarantor_declined' => (bool) $g->guarantor_declined,
                'guarantor_response' => $g->guarantor_response,
                'linked_user' => $g->linkedUser ? [
                    'id' => $g->linkedUser->id,
                    'name' => $g->linkedUser->name,
                    'phone' => $g->linkedUser->phone,
                ] : null,
                'reviewed_by' => $g->reviewer?->name,
                'reviewed_at' => $g->reviewed_at?->toIso8601String(),
            ],
            'artisan' => [
                'profile_id' => $profile?->id,
                'name' => $user?->name,
                'username' => $user?->username,
                'phone' => $user?->phone,
                'email' => $user?->email,
                'tier' => $profile?->tier,
                'profile_status' => $profile?->profile_status,
                'guarantor_verification_status' => $profile?->guarantor_verification_status,
                'preferred_service' => $profile?->preferredCatalogService?->name,
                'services' => $profile?->services?->map(fn ($s) => $s->service?->name)->filter()->values()->all() ?? [],
                'nin_verified' => (bool) optional($user?->kyc)->nin_verified,
                'whatsapp_verified' => (bool) ($profile?->whatsapp_verified ?? false),
            ],
        ];
    }

    public function approve(ArtisanGuarantor $guarantor, Admin $admin): ArtisanGuarantor
    {
        if (! in_array($guarantor->status, [
            ArtisanGuarantorStatus::PendingReview,
            ArtisanGuarantorStatus::AwaitingGuarantor,
            ArtisanGuarantorStatus::CorrectionRequested,
        ], true)) {
            throw ValidationException::withMessages([
                'guarantor' => ['Only pending guarantors can be approved.'],
            ]);
        }

        $guarantor->forceFill([
            'status' => ArtisanGuarantorStatus::Approved,
            'rejection_reason' => null,
            'admin_review_note' => null,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
            'confirm_token_hash' => null,
            'confirm_token_expires_at' => null,
        ])->save();

        $this->audit->log(
            action: 'guarantor.approved',
            auditable: $guarantor,
            actor: $admin,
        );

        $this->guarantors->notifyApproved($guarantor);

        return $guarantor->fresh(['artisanProfile.user', 'reviewer']);
    }

    public function reject(ArtisanGuarantor $guarantor, Admin $admin, string $reason): ArtisanGuarantor
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages([
                'rejection_reason' => ['A rejection reason is required.'],
            ]);
        }

        if ($guarantor->status === ArtisanGuarantorStatus::Approved) {
            throw ValidationException::withMessages([
                'guarantor' => ['Approved guarantors cannot be rejected. Ask the artisan to remove them first.'],
            ]);
        }

        $guarantor->forceFill([
            'status' => ArtisanGuarantorStatus::Rejected,
            'rejection_reason' => $reason,
            'admin_review_note' => null,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
            'confirm_token_hash' => null,
            'confirm_token_expires_at' => null,
        ])->save();

        $this->audit->log(
            action: 'guarantor.rejected',
            auditable: $guarantor,
            actor: $admin,
            metadata: ['reason' => $reason],
        );

        $this->guarantors->notifyRejected($guarantor);

        return $guarantor->fresh(['artisanProfile.user', 'reviewer']);
    }

    public function requestCorrection(ArtisanGuarantor $guarantor, Admin $admin, string $note): ArtisanGuarantor
    {
        $note = trim($note);
        if ($note === '') {
            throw ValidationException::withMessages([
                'admin_review_note' => ['A clarification note is required.'],
            ]);
        }

        if (! in_array($guarantor->status, [
            ArtisanGuarantorStatus::PendingReview,
            ArtisanGuarantorStatus::AwaitingGuarantor,
        ], true)) {
            throw ValidationException::withMessages([
                'guarantor' => ['Only pending guarantors can be sent back for correction.'],
            ]);
        }

        $guarantor->forceFill([
            'status' => ArtisanGuarantorStatus::CorrectionRequested,
            'admin_review_note' => $note,
            'rejection_reason' => null,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ])->save();

        $this->audit->log(
            action: 'guarantor.correction_requested',
            auditable: $guarantor,
            actor: $admin,
            metadata: ['note' => $note],
        );

        $this->guarantors->notifyCorrection($guarantor);

        return $guarantor->fresh(['artisanProfile.user', 'reviewer']);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function typeOptions(): array
    {
        return array_map(
            static fn (ArtisanGuarantorType $t) => ['value' => $t->value, 'label' => $t->label()],
            ArtisanGuarantorType::cases(),
        );
    }
}
