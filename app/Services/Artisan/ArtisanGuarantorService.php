<?php

declare(strict_types=1);

namespace App\Services\Artisan;

use App\Enums\ArtisanGuarantorRollupStatus;
use App\Enums\ArtisanGuarantorStatus;
use App\Enums\ArtisanGuarantorType;
use App\Jobs\Guarantor\SendGuarantorConfirmRequestJob;
use App\Models\ArtisanGuarantor;
use App\Models\ArtisanProfile;
use App\Models\User;
use App\Notifications\Guarantor\GuarantorApprovedNotification;
use App\Notifications\Guarantor\GuarantorCorrectionRequestedNotification;
use App\Notifications\Guarantor\GuarantorRejectedNotification;
use App\Notifications\Guarantor\GuarantorRollupVerifiedNotification;
use App\Notifications\Guarantor\GuarantorSubmittedNotification;
use App\Services\Audit\AuditService;
use App\Services\Notifications\PersistInboxThenPushNotifier;
use App\Support\NigerianPhoneNormalizer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ArtisanGuarantorService
{
    public function __construct(
        private AuditService $audit,
    ) {}

    /**
     * @return array{guarantors: list<array<string, mixed>>, summary: array<string, mixed>}
     */
    public function listForArtisan(ArtisanProfile $profile): array
    {
        $guarantors = $this->activeQuery($profile)->orderBy('id')->get();

        return [
            'guarantors' => $guarantors->map(fn (ArtisanGuarantor $g) => $this->toArtisanArray($g))->values()->all(),
            'summary' => $this->summaryFor($profile, $guarantors),
        ];
    }

    public function findOwned(ArtisanProfile $profile, string $uuid): ArtisanGuarantor
    {
        return $this->activeQuery($profile)->where('uuid', $uuid)->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(ArtisanProfile $profile, array $data, ?User $actor = null): ArtisanGuarantor
    {
        $this->assertCanMutate($profile);
        $this->assertUnderMax($profile);

        $phone = NigerianPhoneNormalizer::normalize((string) $data['phone']);
        $this->assertNotSelf($profile, $phone);
        $this->assertUniquePhone($profile, $phone);

        if (empty($data['consent_confirmed'])) {
            throw ValidationException::withMessages([
                'consent_confirmed' => ['You must confirm that this person agreed to be listed as your guarantor.'],
            ]);
        }

        $selfConfirm = (bool) config('guarantors.self_confirm_enabled', true);
        $status = $selfConfirm
            ? ArtisanGuarantorStatus::AwaitingGuarantor
            : ArtisanGuarantorStatus::PendingReview;

        $guarantor = DB::transaction(function () use ($profile, $data, $phone, $status): ArtisanGuarantor {
            $guarantor = ArtisanGuarantor::query()->create([
                'artisan_profile_id' => $profile->id,
                'linked_user_id' => $this->resolveLinkedUserId($phone),
                'first_name' => trim((string) $data['first_name']),
                'last_name' => trim((string) $data['last_name']),
                'phone_e164' => $phone,
                'email' => isset($data['email']) && trim((string) $data['email']) !== ''
                    ? trim((string) $data['email'])
                    : null,
                'guarantor_type' => ArtisanGuarantorType::from((string) $data['guarantor_type']),
                'relationship_note' => isset($data['relationship_note'])
                    ? trim((string) $data['relationship_note']) ?: null
                    : null,
                'consent_confirmed_at' => now(),
                'status' => $status,
            ]);

            $this->syncRollup($profile);

            return $guarantor;
        });

        $this->audit->log(
            action: 'guarantor.submitted',
            auditable: $guarantor,
            actor: $actor ?? $profile->user,
            newValues: ['status' => $guarantor->status->value],
        );

        if ($selfConfirm) {
            SendGuarantorConfirmRequestJob::dispatch($guarantor->id);
        }

        $user = $profile->user;
        if ($user) {
            PersistInboxThenPushNotifier::send($user, new GuarantorSubmittedNotification($guarantor));
        }

        return $guarantor->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(ArtisanProfile $profile, ArtisanGuarantor $guarantor, array $data, ?User $actor = null): ArtisanGuarantor
    {
        $this->assertOwns($profile, $guarantor);
        $this->assertCanMutate($profile);

        if ($guarantor->status === ArtisanGuarantorStatus::Approved) {
            throw ValidationException::withMessages([
                'guarantor' => ['Approved guarantors cannot be edited. Remove them if you need to change details.'],
            ]);
        }

        if ($guarantor->status === ArtisanGuarantorStatus::Rejected) {
            throw ValidationException::withMessages([
                'guarantor' => ['Rejected guarantors cannot be edited. Use Replace Guarantor instead.'],
            ]);
        }

        if (! $guarantor->status->isEditableByArtisan()) {
            throw ValidationException::withMessages([
                'guarantor' => ['This guarantor cannot be edited in its current status.'],
            ]);
        }

        $oldPhone = $guarantor->phone_e164;
        $newPhone = array_key_exists('phone', $data)
            ? NigerianPhoneNormalizer::normalize((string) $data['phone'])
            : $oldPhone;

        if ($newPhone !== $oldPhone) {
            $this->assertNotSelf($profile, $newPhone);
            $this->assertUniquePhone($profile, $newPhone, $guarantor->id);
        }

        $identifyingChanged = false;
        $updates = [];

        if (array_key_exists('first_name', $data)) {
            $updates['first_name'] = trim((string) $data['first_name']);
            $identifyingChanged = $identifyingChanged || $updates['first_name'] !== $guarantor->first_name;
        }
        if (array_key_exists('last_name', $data)) {
            $updates['last_name'] = trim((string) $data['last_name']);
            $identifyingChanged = $identifyingChanged || $updates['last_name'] !== $guarantor->last_name;
        }
        if (array_key_exists('phone', $data)) {
            $updates['phone_e164'] = $newPhone;
            $identifyingChanged = $identifyingChanged || $newPhone !== $oldPhone;
            $updates['linked_user_id'] = $this->resolveLinkedUserId($newPhone);
        }
        if (array_key_exists('email', $data)) {
            $email = trim((string) ($data['email'] ?? ''));
            $updates['email'] = $email !== '' ? $email : null;
            $identifyingChanged = $identifyingChanged || $updates['email'] !== $guarantor->email;
        }
        if (array_key_exists('guarantor_type', $data)) {
            $updates['guarantor_type'] = ArtisanGuarantorType::from((string) $data['guarantor_type']);
        }
        if (array_key_exists('relationship_note', $data)) {
            $note = trim((string) ($data['relationship_note'] ?? ''));
            $updates['relationship_note'] = $note !== '' ? $note : null;
        }

        $selfConfirm = (bool) config('guarantors.self_confirm_enabled', true);
        $shouldRecontact = $selfConfirm && $identifyingChanged;

        if ($shouldRecontact) {
            $updates['status'] = ArtisanGuarantorStatus::AwaitingGuarantor;
            $updates['guarantor_confirmed_at'] = null;
            $updates['guarantor_response'] = null;
            $updates['guarantor_declined'] = false;
            $updates['rejection_reason'] = null;
            $updates['admin_review_note'] = null;
            $updates['reviewed_by'] = null;
            $updates['reviewed_at'] = null;
            $updates['reminder_sent_at'] = null;
        } elseif ($guarantor->status === ArtisanGuarantorStatus::CorrectionRequested) {
            $updates['status'] = $selfConfirm
                ? ArtisanGuarantorStatus::AwaitingGuarantor
                : ArtisanGuarantorStatus::PendingReview;
            $updates['admin_review_note'] = null;
        }

        $guarantor->fill($updates)->save();
        $this->syncRollup($profile);

        $this->audit->log(
            action: 'guarantor.edited',
            auditable: $guarantor,
            actor: $actor ?? $profile->user,
            newValues: $updates,
        );

        if ($shouldRecontact || ($selfConfirm && ($guarantor->status === ArtisanGuarantorStatus::AwaitingGuarantor))) {
            SendGuarantorConfirmRequestJob::dispatch($guarantor->id);
        }

        return $guarantor->fresh();
    }

    public function delete(ArtisanProfile $profile, ArtisanGuarantor $guarantor, ?User $actor = null): void
    {
        $this->assertOwns($profile, $guarantor);
        $this->assertCanMutate($profile);

        $guarantor->delete();
        $this->syncRollup($profile);

        $this->audit->log(
            action: 'guarantor.removed',
            auditable: $guarantor,
            actor: $actor ?? $profile->user,
            metadata: ['action' => 'removed'],
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function replace(ArtisanProfile $profile, ArtisanGuarantor $guarantor, array $data, ?User $actor = null): ArtisanGuarantor
    {
        $this->assertOwns($profile, $guarantor);
        $this->assertCanMutate($profile);

        if (! $guarantor->status->isReplaceable()) {
            throw ValidationException::withMessages([
                'guarantor' => ['Only rejected or correction-requested guarantors can be replaced.'],
            ]);
        }

        return DB::transaction(function () use ($profile, $guarantor, $data, $actor): ArtisanGuarantor {
            // Temporarily soft-delete so unique phone check allows reuse of same person details if needed
            $oldId = $guarantor->id;
            $guarantor->delete();

            // Count after delete so create max check treats this as a free slot
            $replacement = $this->create($profile, $data, $actor);

            ArtisanGuarantor::withTrashed()->whereKey($oldId)->update([
                'replaced_by_id' => $replacement->id,
            ]);

            $this->audit->log(
                action: 'guarantor.replaced',
                auditable: $replacement,
                actor: $actor ?? $profile->user,
                metadata: ['replaced_guarantor_id' => $oldId],
            );

            return $replacement;
        });
    }

    public function resendConfirm(ArtisanProfile $profile, ArtisanGuarantor $guarantor): ArtisanGuarantor
    {
        $this->assertOwns($profile, $guarantor);

        if (! (bool) config('guarantors.self_confirm_enabled', true)) {
            throw ValidationException::withMessages([
                'guarantor' => ['Guarantor self-confirm is disabled.'],
            ]);
        }

        if (! in_array($guarantor->status, [
            ArtisanGuarantorStatus::AwaitingGuarantor,
            ArtisanGuarantorStatus::PendingReview,
            ArtisanGuarantorStatus::CorrectionRequested,
        ], true)) {
            throw ValidationException::withMessages([
                'guarantor' => ['This guarantor cannot be re-contacted in its current status.'],
            ]);
        }

        $guarantor->forceFill([
            'status' => ArtisanGuarantorStatus::AwaitingGuarantor,
            'guarantor_confirmed_at' => null,
            'guarantor_response' => null,
            'guarantor_declined' => false,
            'reminder_sent_at' => null,
        ])->save();

        SendGuarantorConfirmRequestJob::dispatch($guarantor->id);

        return $guarantor->fresh();
    }

    /**
     * @param  Collection<int, ArtisanGuarantor>|null  $guarantors
     * @return array<string, mixed>
     */
    public function summaryFor(ArtisanProfile $profile, ?Collection $guarantors = null): array
    {
        $guarantors ??= $this->activeQuery($profile)->get();
        $rollup = $this->computeRollup($guarantors);
        $approved = $guarantors->where('status', ArtisanGuarantorStatus::Approved)->count();
        $min = (int) config('guarantors.min_required', 2);
        $max = (int) config('guarantors.max_allowed', 3);

        return [
            'status' => $rollup->value,
            'status_label' => $rollup->label(),
            'required' => $min,
            'max_allowed' => $max,
            'added_count' => $guarantors->count(),
            'approved_count' => $approved,
            'is_reliable' => $rollup === ArtisanGuarantorRollupStatus::Verified,
            'can_add' => $guarantors->count() < $max,
        ];
    }

    /**
     * @param  Collection<int, ArtisanGuarantor>  $guarantors
     */
    public function computeRollup(Collection $guarantors): ArtisanGuarantorRollupStatus
    {
        $min = (int) config('guarantors.min_required', 2);
        $count = $guarantors->count();
        $approved = $guarantors->where('status', ArtisanGuarantorStatus::Approved)->count();

        if ($approved >= $min) {
            return ArtisanGuarantorRollupStatus::Verified;
        }

        if ($count < $min) {
            return ArtisanGuarantorRollupStatus::Incomplete;
        }

        $needsAction = $guarantors->contains(
            fn (ArtisanGuarantor $g) => in_array($g->status, [
                ArtisanGuarantorStatus::Rejected,
                ArtisanGuarantorStatus::CorrectionRequested,
            ], true)
        );

        if ($needsAction) {
            return ArtisanGuarantorRollupStatus::ActionRequired;
        }

        return ArtisanGuarantorRollupStatus::Pending;
    }

    public function syncRollup(ArtisanProfile $profile): ArtisanGuarantorRollupStatus
    {
        $guarantors = $this->activeQuery($profile)->get();
        $rollup = $this->computeRollup($guarantors);
        $previous = $profile->guarantor_verification_status;

        if ($previous !== $rollup->value) {
            $profile->forceFill(['guarantor_verification_status' => $rollup->value])->save();
        }

        if (
            $rollup === ArtisanGuarantorRollupStatus::Verified
            && $previous !== ArtisanGuarantorRollupStatus::Verified->value
            && $profile->user
        ) {
            PersistInboxThenPushNotifier::send(
                $profile->user,
                new GuarantorRollupVerifiedNotification($profile),
            );
        }

        return $rollup;
    }

    public function notifyApproved(ArtisanGuarantor $guarantor): void
    {
        $user = $guarantor->artisanProfile?->user;
        if ($user) {
            PersistInboxThenPushNotifier::send($user, new GuarantorApprovedNotification($guarantor));
        }
        if ($guarantor->artisanProfile) {
            $this->syncRollup($guarantor->artisanProfile);
        }
    }

    public function notifyRejected(ArtisanGuarantor $guarantor): void
    {
        $user = $guarantor->artisanProfile?->user;
        if ($user) {
            PersistInboxThenPushNotifier::send($user, new GuarantorRejectedNotification($guarantor));
        }
        if ($guarantor->artisanProfile) {
            $this->syncRollup($guarantor->artisanProfile);
        }
    }

    public function notifyCorrection(ArtisanGuarantor $guarantor): void
    {
        $user = $guarantor->artisanProfile?->user;
        if ($user) {
            PersistInboxThenPushNotifier::send($user, new GuarantorCorrectionRequestedNotification($guarantor));
        }
        if ($guarantor->artisanProfile) {
            $this->syncRollup($guarantor->artisanProfile);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toArtisanArray(ArtisanGuarantor $g): array
    {
        return [
            'uuid' => $g->uuid,
            'first_name' => $g->first_name,
            'last_name' => $g->last_name,
            'full_name' => $g->full_name,
            'phone' => $g->phone_e164,
            'email' => $g->email,
            'guarantor_type' => $g->guarantor_type->value,
            'guarantor_type_label' => $g->guarantor_type->label(),
            'relationship_note' => $g->relationship_note,
            'status' => $g->status->value,
            'status_label' => $g->status->label(),
            'rejection_reason' => $g->rejection_reason,
            'admin_review_note' => $g->admin_review_note,
            'guarantor_confirmed_at' => $g->guarantor_confirmed_at?->toIso8601String(),
            'guarantor_declined' => (bool) $g->guarantor_declined,
            'can_edit' => $g->status->isEditableByArtisan(),
            'can_replace' => $g->status->isReplaceable(),
            'can_remove' => true,
            'can_resend' => (bool) config('guarantors.self_confirm_enabled', true)
                && in_array($g->status, [
                    ArtisanGuarantorStatus::AwaitingGuarantor,
                    ArtisanGuarantorStatus::PendingReview,
                    ArtisanGuarantorStatus::CorrectionRequested,
                ], true),
            'created_at' => $g->created_at?->toIso8601String(),
            'updated_at' => $g->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<ArtisanGuarantor>
     */
    private function activeQuery(ArtisanProfile $profile)
    {
        return ArtisanGuarantor::query()
            ->where('artisan_profile_id', $profile->id)
            ->whereNull('replaced_by_id');
    }

    private function assertOwns(ArtisanProfile $profile, ArtisanGuarantor $guarantor): void
    {
        if ((int) $guarantor->artisan_profile_id !== (int) $profile->id) {
            abort(404);
        }
    }

    private function assertCanMutate(ArtisanProfile $profile): void
    {
        if ($profile->profile_status === 'suspended') {
            throw ValidationException::withMessages([
                'guarantor' => ['Your artisan account is suspended. You cannot manage guarantors right now.'],
            ]);
        }
    }

    private function assertUnderMax(ArtisanProfile $profile): void
    {
        $max = (int) config('guarantors.max_allowed', 3);
        $count = $this->activeQuery($profile)->count();
        if ($count >= $max) {
            throw ValidationException::withMessages([
                'guarantor' => ["You can add at most {$max} guarantors."],
            ]);
        }
    }

    private function assertUniquePhone(ArtisanProfile $profile, string $phone, ?int $ignoreId = null): void
    {
        $q = $this->activeQuery($profile)->where('phone_e164', $phone);
        if ($ignoreId !== null) {
            $q->where('id', '!=', $ignoreId);
        }
        if ($q->exists()) {
            throw ValidationException::withMessages([
                'phone' => ['This phone number is already listed as one of your guarantors.'],
            ]);
        }
    }

    private function assertNotSelf(ArtisanProfile $profile, string $phone): void
    {
        $own = $profile->user?->phone;
        if ($own === null || $own === '') {
            return;
        }
        try {
            $ownNormalized = NigerianPhoneNormalizer::normalize((string) $own);
        } catch (\Throwable) {
            return;
        }
        if ($ownNormalized === $phone) {
            throw ValidationException::withMessages([
                'phone' => ['You cannot list yourself as a guarantor.'],
            ]);
        }
    }

    private function resolveLinkedUserId(string $phone): ?int
    {
        $user = User::query()->where('phone', $phone)->first();
        if ($user) {
            return (int) $user->id;
        }

        // Also try common local formats stored without +
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        $candidates = array_unique(array_filter([
            $phone,
            $digits,
            str_starts_with($digits, '234') ? '0'.substr($digits, 3) : null,
            '+'.$digits,
        ]));

        $match = User::query()->whereIn('phone', $candidates)->first();

        return $match ? (int) $match->id : null;
    }
}
