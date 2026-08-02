<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Enums\ArtisanProfileStatus;
use App\Enums\ArtisanVerificationDecisionAction;
use App\Events\ArtisanApproved;
use App\Events\ArtisanRejected;
use App\Models\Admin;
use App\Models\ArtisanProfile;
use App\Models\User;
use App\Services\Audit\AuditService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class VerificationService
{
    public function __construct(
        private AuditService $audit,
    ) {}

    /** @param array<int|string, mixed> $validated */
    public function approveArtisan(ArtisanProfile $profile, Admin|User $admin, array $validated = []): ArtisanProfile
    {
        $notes = null;
        if (isset($validated['notes']) && is_string($validated['notes'])) {
            $notes = $validated['notes'];
        }

        return $this->recordDecision($profile, $admin, ArtisanVerificationDecisionAction::Approve, $notes);
    }

    /** @param array{reason:string, notes?:string|null} $validated */
    public function rejectArtisan(ArtisanProfile $profile, Admin|User $admin, array $validated): ArtisanProfile
    {
        $notes = isset($validated['notes']) && is_string($validated['notes']) ? $validated['notes'] : null;

        return $this->recordDecision($profile, $admin, ArtisanVerificationDecisionAction::Reject, $notes, $validated['reason']);
    }

    /**
     * @param  non-empty-string  $bucket  incomplete | submitted | verified | rejected
     */
    public function verificationQueueBucket(string $bucket, int $perPage = 25, ?string $search = null): LengthAwarePaginator
    {
        $perPage = max(5, min(100, $perPage));
        /** @var Builder<ArtisanProfile> $query */
        $query = ArtisanProfile::query()->with(['user', 'user.kyc']);
        $b = strtolower($bucket);

        if ($b === 'verified') {
            $query->where('profile_status', ArtisanProfileStatus::Approved->value);
        } elseif ($b === 'incomplete') {
            $query->whereIn('profile_status', ['incomplete', ArtisanProfileStatus::Draft->value]);
        } elseif ($b === 'rejected') {
            $query->whereIn('profile_status', [ArtisanProfileStatus::Rejected->value, 'suspended']);
        } else {
            $query->where(function (Builder $w): void {
                $w->where('profile_status', ArtisanProfileStatus::PendingReview->value)
                    ->orWhere(function (Builder $w2): void {
                        $w2->whereNotNull('verification_submitted_at')
                            ->whereNull('verification_reviewed_at');
                    });
            });
        }

        $term = is_string($search) ? trim($search) : '';
        if ($term !== '') {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $term).'%';
            $query->where(function (Builder $w) use ($like): void {
                $w->where('brand_name', 'like', $like)
                    ->orWhere('whatsapp_number', 'like', $like)
                    ->orWhereHas('user', function (Builder $uq) use ($like): void {
                        $uq->where('name', 'like', $like)
                            ->orWhere('phone', 'like', $like)
                            ->orWhere('email', 'like', $like)
                            ->orWhere('username', 'like', $like);
                    });
            });
        }

        return $query
            ->orderByDesc('updated_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function verificationQueue(int $perPage = 25): LengthAwarePaginator
    {
        return $this->verificationQueueBucket('submitted', $perPage);
    }

    public function recordDecision(
        ArtisanProfile $profile,
        Admin|User $admin,
        ArtisanVerificationDecisionAction $action,
        ?string $notes = null,
        ?string $rejectionReason = null,
        ?bool $stampReviewStarted = null,
    ): ArtisanProfile {
        return DB::transaction(function () use ($profile, $admin, $action, $notes, $rejectionReason, $stampReviewStarted): ArtisanProfile {
            $profile->refresh();

            $shouldStamp = $stampReviewStarted ?? true;

            if ($shouldStamp === true && $profile->verification_submitted_at !== null && $profile->verification_review_started_at === null) {
                $profile->verification_review_started_at = Carbon::now();
                $profile->save();
                $profile->refresh();
            }

            if ($notes !== null && $notes !== '') {
                $profile->verification_admin_notes_internal = $notes;
            }

            match ($action) {
                ArtisanVerificationDecisionAction::Approve => $this->applyApprove($profile, $admin),
                ArtisanVerificationDecisionAction::Reject => $this->applyReject($profile, $admin, $rejectionReason ?? $notes ?? ''),
                ArtisanVerificationDecisionAction::RequestChanges => $this->applyRequestChanges($profile, $admin, $rejectionReason ?? $notes ?? ''),
            };

            return $profile->fresh([
                'user',
                'user.kyc',
                'preferredCatalogService',
                'services',
                'certifications',
                'portfolioPhotos',
            ]) ?? $profile;
        });
    }

    private function applyApprove(ArtisanProfile $profile, Admin|User $admin): void
    {
        $previousStatus = $profile->profile_status instanceof ArtisanProfileStatus
            ? $profile->profile_status->value
            : (string) $profile->profile_status;

        $profile->profile_status = ArtisanProfileStatus::Approved;
        $profile->approved_at = Carbon::now();
        $profile->approved_by = $this->approverUserId($admin);
        $profile->rejection_reason = null;
        $profile->verification_reviewed_at = Carbon::now();
        $profile->verification_last_action = ArtisanVerificationDecisionAction::Approve->value;
        $profile->save();

        ArtisanApproved::dispatch($profile);

        $this->audit->log(
            action: 'artisan.approved',
            auditable: $profile,
            actor: $admin,
            oldValues: ['profile_status' => $previousStatus],
            newValues: ['profile_status' => ArtisanProfileStatus::Approved->value],
            metadata: [
                'event' => 'artisan.approved',
                'artisan_profile_id' => $profile->id,
                'artisan_user_id' => $profile->user_id,
                'approved_at' => $profile->approved_at?->toIso8601String(),
                'reviewer' => $admin instanceof Admin
                    ? ['type' => 'admin', 'id' => $admin->id, 'email' => $admin->email]
                    : ['type' => 'user', 'id' => $admin->id],
            ],
        );
    }

    private function applyReject(ArtisanProfile $profile, Admin|User $admin, string $reason): void
    {
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => [trans('A reason is required to reject.')]]);
        }

        $previousStatus = $profile->profile_status instanceof ArtisanProfileStatus
            ? $profile->profile_status->value
            : (string) $profile->profile_status;

        $profile->profile_status = ArtisanProfileStatus::Rejected;
        $profile->rejection_reason = $reason;
        $profile->approved_at = null;
        $profile->approved_by = null;
        $profile->verification_submitted_at = null;
        $profile->verification_reviewed_at = Carbon::now();
        $profile->verification_last_action = ArtisanVerificationDecisionAction::Reject->value;
        $profile->profile_submit_nudge_count = 0;
        $profile->last_profile_submit_nudge_at = null;
        $profile->save();

        ArtisanRejected::dispatch($profile);

        $this->audit->log(
            action: 'artisan.rejected',
            auditable: $profile,
            actor: $admin,
            oldValues: ['profile_status' => $previousStatus],
            newValues: ['profile_status' => ArtisanProfileStatus::Rejected->value, 'reason' => $reason],
            metadata: ['reason' => $reason],
        );
    }

    private function applyRequestChanges(ArtisanProfile $profile, Admin|User $admin, string $instructions): void
    {
        if ($instructions === '') {
            throw ValidationException::withMessages(['notes' => [trans('Please describe requested changes.')]]);
        }

        $previousStatus = $profile->profile_status instanceof ArtisanProfileStatus
            ? $profile->profile_status->value
            : (string) $profile->profile_status;

        $profile->profile_status = ArtisanProfileStatus::Draft;
        $profile->rejection_reason = $instructions;
        $profile->approved_at = null;
        $profile->approved_by = null;
        $profile->verification_submitted_at = null;
        $profile->verification_reviewed_at = Carbon::now();
        $profile->verification_last_action = ArtisanVerificationDecisionAction::RequestChanges->value;
        $profile->profile_submit_nudge_count = 0;
        $profile->last_profile_submit_nudge_at = null;
        $profile->save();

        ArtisanRejected::dispatch($profile);

        $this->audit->log(
            action: 'artisan.verification_requested_changes',
            auditable: $profile,
            actor: $admin,
            oldValues: ['profile_status' => $previousStatus],
            newValues: ['profile_status' => ArtisanProfileStatus::Draft->value, 'instructions' => $instructions],
            metadata: ['instructions' => $instructions],
        );
    }

    /** @param array{nin_verified?:bool|string, nin_status?:string|null, reason?:string|null, admin_details?:string|null} $validated */
    public function ninOverride(ArtisanProfile $profile, Admin|User $admin, array $validated): void
    {
        $user = $profile->user;
        abort_if(! $user, 404);

        DB::transaction(function () use ($profile, $admin, $validated, $user) {
            $kyc = $user->kyc;
            abort_if(! $kyc, 422, 'User has no KYC record.');
            $old = [
                'nin_verified' => $kyc->nin_verified,
                'nin_status' => $kyc->nin_status,
                'nin_admin_verification_detail' => $kyc->nin_admin_verification_detail,
            ];

            $verified = isset($validated['nin_verified']) ? filter_var($validated['nin_verified'], FILTER_VALIDATE_BOOLEAN) : null;

            $status = isset($validated['nin_status']) && is_string($validated['nin_status']) && $validated['nin_status'] !== ''
                ? $validated['nin_status']
                : $kyc->nin_status;

            if ($verified !== null) {
                $kyc->nin_verified = $verified;
            }
            if ($status !== null) {
                $kyc->nin_status = $status;
            }
            if (array_key_exists('admin_details', $validated)) {
                $detail = $validated['admin_details'];
                $kyc->nin_admin_verification_detail = is_string($detail) && $detail !== '' ? $detail : null;
            }
            $kyc->save();

            $this->audit->log(
                action: 'artisan.nin_override',
                auditable: $profile,
                actor: $admin,
                oldValues: $old,
                newValues: [
                    'nin_verified' => $kyc->nin_verified,
                    'nin_status' => $kyc->nin_status,
                    'nin_admin_verification_detail' => $kyc->nin_admin_verification_detail,
                ],
                metadata: [
                    'reason' => $validated['reason'] ?? null,
                    'admin_details' => $validated['admin_details'] ?? null,
                ],
            );
        });
    }

    /**
     * {@see ArtisanProfile::$approved_by} references {@see User}; panel admins live on {@see Admin}.
     * When the actor is an Admin, resolve a {@see User} row by matching email so the FK stays valid.
     */
    private function approverUserId(Admin|User $admin): ?int
    {
        if ($admin instanceof User) {
            return $admin->id;
        }

        $email = strtolower(trim($admin->email));

        if ($email === '') {
            return null;
        }

        /** @var int|string|null $id */
        $id = User::query()->whereRaw('LOWER(email) = ?', [$email])->value('id');

        return $id !== null ? (int) $id : null;
    }
}
