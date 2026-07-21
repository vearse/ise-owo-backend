<?php

namespace App\Services\Artisan;

use App\DTOs\Artisan\ReadinessReport;
use App\Models\ArtisanProfile;
use App\Models\ArtisanAvailability;
use App\Models\User;
use App\Models\UserKyc;

class ArtisanReadinessService
{
    /** Minimum weighted completion (%) before an artisan may submit for admin review. */
    public const int SUBMIT_FOR_REVIEW_MIN_COMPLETION = 90;

    public function getReadinessReport(ArtisanProfile $profile): ReadinessReport
    {
        return new ReadinessReport(
            steps: [
                'profile_photo' => $this->hasProfilePhoto($profile),
                'email_verified' => $this->hasVerifiedEmail($profile),
                'bio' => $this->hasBio($profile),
                'whatsapp' => $this->hasVerifiedWhatsapp($profile),
                'availability' => $this->hasWeeklyAvailability($profile),
                'nin_verified' => $this->hasVerifiedNin($profile),
                'service_selected' => $this->hasAtLeastOneService($profile),
                'preferred_service' => $this->hasPreferredService($profile),
                'coverage_area' => $this->hasCoverageArea($profile),
            ],
            isReady: $this->isReadyForListing($profile),
            canSubmitForReview: $this->canSubmitForReview($profile),
            completion: $this->calculateCompletion($profile),
            profileStatus: $profile->profile_status,
        );
    }

    public function canSubmitForReview(ArtisanProfile $profile): bool
    {
        return $this->calculateCompletion($profile) >= self::SUBMIT_FOR_REVIEW_MIN_COMPLETION;
    }

    public function isReadyForListing(ArtisanProfile $profile): bool
    {
        return $this->hasProfilePhoto($profile)
            && $this->hasVerifiedEmail($profile)
            && $this->hasVerifiedNin($profile)
            && $this->hasVerifiedWhatsapp($profile)
            && $this->hasAtLeastOneService($profile)
            && $this->hasPreferredService($profile)
            && $this->hasCoverageArea($profile);
    }

    public function calculateCompletion(ArtisanProfile $profile): int
    {
        $score = 0;
        if ($this->hasProfilePhoto($profile)) {
            $score += 15;
        }
        if ($this->hasVerifiedEmail($profile)) {
            $score += 10;
        }
        if ($this->hasVerifiedNin($profile)) {
            $score += 25;
        }
        if ($this->hasVerifiedWhatsapp($profile)) {
            $score += 10;
        }
        if ($this->hasWeeklyAvailability($profile)) {
            $score += 10;
        }
        if ($this->hasAtLeastOneService($profile)) {
            $score += 20;
        }
        if ($this->hasPreferredService($profile)) {
            $score += 10;
        }
        if ($this->hasCoverageArea($profile)) {
            $score += 5;
        }
        if ($this->hasCertification($profile)) {
            $score += 5;
        }

        return min($score, 100);
    }

    public function hasProfilePhoto(ArtisanProfile $profile): bool
    {
        $user = User::query()->find($profile->user_id);

        return $user && $user->avatar && $user->avatar !== '';
    }

    public function hasVerifiedEmail(ArtisanProfile $profile): bool
    {
        $user = User::query()->find($profile->user_id);

        return $user !== null && $user->email_verified_at !== null;
    }

    public function hasBio(ArtisanProfile $profile): bool
    {
        return $profile->bio !== null && strlen(trim($profile->bio)) > 10;
    }

    public function hasVerifiedWhatsapp(ArtisanProfile $profile): bool
    {
        return $profile->whatsapp_verified && $profile->whatsapp_number !== null && $profile->whatsapp_number !== '';
    }

    public function hasWeeklyAvailability(ArtisanProfile $profile): bool
    {
        return ArtisanAvailability::query()
            ->where('artisan_profile_id', $profile->id)
            ->where('is_available', true)
            ->whereNotNull('start_time')
            ->whereNotNull('end_time')
            ->where('start_time', '!=', '')
            ->where('end_time', '!=', '')
            ->exists();
    }

    public function hasVerifiedNin(ArtisanProfile $profile): bool
    {
        $kyc = UserKyc::query()->where('user_id', $profile->user_id)->first();

        return $kyc && $kyc->nin_verified;
    }

    public function hasAtLeastOneService(ArtisanProfile $profile): bool
    {
        return $profile->services()->where('status', 'active')->exists();
    }

    public function hasPreferredService(ArtisanProfile $profile): bool
    {
        return $profile->preferred_catalog_service_id !== null;
    }

    public function hasCoverageArea(ArtisanProfile $profile): bool
    {
        return $profile->base_lga_id !== null;
    }

    public function hasCertification(ArtisanProfile $profile): bool
    {
        return $profile->certifications()->exists();
    }
}
