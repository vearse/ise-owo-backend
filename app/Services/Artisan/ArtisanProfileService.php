<?php

namespace App\Services\Artisan;

use App\Events\ArtisanApproved;
use App\Events\ArtisanRejected;
use App\Events\ArtisanSuspended;
use App\Models\ArtisanProfile;
use App\Models\Lga;
use App\Models\User;
use App\Services\Marketplace\MarketplaceCoverageService;
use Illuminate\Validation\ValidationException;

class ArtisanProfileService
{
    public function __construct(
        private ArtisanReadinessService $readiness,
        private MarketplaceCoverageService $coverage,
    ) {}

    public function completion(User $user): array
    {
        $profile = $user->artisanProfile;
        if (! $profile) {
            return ['percentage' => 0, 'missing' => ['profile'], 'readiness' => null];
        }

        $report = $this->readiness->getReadinessReport($profile);
        $missing = array_keys(array_filter($report->steps, fn (bool $v) => ! $v));

        return [
            'percentage' => $report->completion,
            'missing' => $missing,
            'readiness' => $report->toArray(),
            'profile_status' => $profile->profile_status,
        ];
    }

    public function updateProfile(User $user, array $data): ArtisanProfile
    {
        $profile = $user->artisanProfile ?? $user->artisanProfile()->create([
            'profile_status' => 'incomplete',
        ]);

        $attributes = [
            'bio' => $data['bio'] ?? $profile->bio,
            'years_experience' => $data['years_experience'] ?? $profile->years_experience,
        ];
        if (array_key_exists('work_address', $data)) {
            $wa = $data['work_address'];
            $attributes['work_address'] = $wa === null || $wa === '' ? null : mb_substr(trim((string) $wa), 0, 500);
        }
        if (array_key_exists('brand_name', $data)) {
            $bn = $data['brand_name'];
            $attributes['brand_name'] = $bn === null || trim((string) $bn) === '' ? null : mb_substr(trim((string) $bn), 0, 120);
        }
        if (array_key_exists('avatar_display_preference', $data)) {
            $pref = strtolower(trim((string) $data['avatar_display_preference']));
            if ($pref === 'brand' && ! filled($profile->brand_photo_url)) {
                throw ValidationException::withMessages([
                    'avatar_display_preference' => ['Upload a brand photo before selecting brand display.'],
                ]);
            }
            $attributes['avatar_display_preference'] = $pref === 'brand' ? 'brand' : 'live';
        }
        if (array_key_exists('is_available', $data)) {
            $attributes['is_available'] = (bool) $data['is_available'];
        }
        $profile->fill($attributes)->save();

        if (isset($data['face_photo'])) {
            $kyc = $user->kyc ?? $user->kyc()->create([]);
            $kyc->forceFill(['face_photo' => $data['face_photo']])->save();
        }

        return $profile->fresh();
    }

    public function setWhatsapp(ArtisanProfile $profile, string $phone): void
    {
        $profile->forceFill([
            'whatsapp_number' => $phone,
            'whatsapp_verified' => true,
        ])->save();
    }

    public function setCoverage(ArtisanProfile $profile, ?int $baseLgaId, ?array $coverageLgaIds): void
    {
        $coverageLgaIds = $coverageLgaIds ?? [];
        $coverageLgaIds = array_values(array_unique(array_map('intval', $coverageLgaIds)));
        if (count($coverageLgaIds) > 5) {
            throw ValidationException::withMessages([
                'coverage_lga_ids' => ['You can select at most 5 LGAs.'],
            ]);
        }

        $lga = $baseLgaId ? Lga::query()->find($baseLgaId) : null;
        if ($baseLgaId !== null) {
            $this->coverage->assertBaseLgaInServicedState($baseLgaId);
        }
        $profile->forceFill([
            'base_lga_id' => $baseLgaId,
            'base_state_id' => $lga?->state_id,
            'coverage_lga_ids' => $coverageLgaIds !== [] ? $coverageLgaIds : null,
        ])->save();
    }

    public function submitForReview(ArtisanProfile $profile): void
    {
        if (! $this->readiness->canSubmitForReview($profile)) {
            throw ValidationException::withMessages([
                'profile' => [
                    'Reach at least '.ArtisanReadinessService::SUBMIT_FOR_REVIEW_MIN_COMPLETION.'% profile completion before submitting for review.',
                ],
            ]);
        }

        $profile->verification_submitted_at = now();
        $this->transitionStatus($profile, 'pending_review');
    }

    /**
     * @param  'incomplete'|'pending_review'|'approved'|'rejected'|'suspended'  $to
     */
    public function transitionStatus(ArtisanProfile $profile, string $to, ?string $reason = null, ?User $actor = null): ArtisanProfile
    {
        $from = $profile->profile_status;
        if ($from === $to) {
            return $profile;
        }

        $profile->profile_status = $to;
        if ($to === 'rejected') {
            $profile->rejection_reason = $reason;
        }
        if ($to === 'approved') {
            $profile->approved_at = now();
            $profile->approved_by = $actor?->id;
            $profile->rejection_reason = null;
        }
        $profile->save();

        match ($to) {
            'approved' => ArtisanApproved::dispatch($profile->fresh()),
            'rejected' => ArtisanRejected::dispatch($profile->fresh()),
            'suspended' => ArtisanSuspended::dispatch($profile->fresh()),
            default => null,
        };

        return $profile->fresh();
    }
}
