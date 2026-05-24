<?php

namespace App\Observers;

use App\Models\ArtisanProfile;
use App\Models\ArtisanService;
use App\Models\JobReview;

class JobReviewObserver
{
    public function saved(JobReview $review): void
    {
        if (! $review->is_published) {
            return;
        }

        $categoryId = $review->service_category_id;
        if (! $categoryId && $review->artisan_service_id) {
            $categoryId = ArtisanService::query()
                ->whereKey($review->artisan_service_id)
                ->value('service_category_id');
            if ($categoryId) {
                JobReview::query()->whereKey($review->id)->update(['service_category_id' => $categoryId]);
                $review->service_category_id = (int) $categoryId;
            }
        }

        if (! $categoryId && $review->job_id) {
            $job = $review->job()->first(['id', 'service_category_id', 'service_id']);
            if ($job) {
                $categoryId = JobReview::resolveServiceCategoryId(
                    $job,
                    $review->artisan_service_id
                        ? ArtisanService::query()->find($review->artisan_service_id)
                        : null
                );
                if ($categoryId) {
                    JobReview::query()->whereKey($review->id)->update(['service_category_id' => $categoryId]);
                    $review->service_category_id = $categoryId;
                }
            }
        }

        if (! $categoryId) {
            $this->refreshProfileAggregates($review->artisan_profile_id);

            return;
        }

        $this->refreshServiceRating($review->artisan_profile_id, (int) $categoryId);
        $this->refreshProfileAggregates($review->artisan_profile_id);
    }

    private function refreshServiceRating(int $profileId, int $categoryId): void
    {
        $avg = JobReview::query()
            ->where('artisan_profile_id', $profileId)
            ->where('service_category_id', $categoryId)
            ->where('is_published', true)
            ->avg('rating');

        ArtisanService::query()
            ->where('artisan_profile_id', $profileId)
            ->where('service_category_id', $categoryId)
            ->update([
                'service_rating' => round((float) ($avg ?? 0), 2),
            ]);
    }

    private function refreshProfileAggregates(int $profileId): void
    {
        $profile = ArtisanProfile::query()->find($profileId);
        if (! $profile) {
            return;
        }

        $avgProfile = JobReview::query()
            ->where('artisan_profile_id', $profileId)
            ->where('is_published', true)
            ->avg('rating');
        $avgProfile = round((float) ($avgProfile ?? 0), 2);

        $totalReviews = JobReview::query()
            ->where('artisan_profile_id', $profileId)
            ->where('is_published', true)
            ->count();

        $totalJobs = $profile->total_jobs;
        $tier = 'starter';
        if ($totalJobs >= 100 && $avgProfile >= 4.8) {
            $tier = 'elite';
        } elseif ($totalJobs >= 30 && $avgProfile >= 4.5) {
            $tier = 'pro';
        } elseif ($totalJobs >= 10 && $avgProfile >= 4.0) {
            $tier = 'trusted';
        }

        $profile->forceFill([
            'average_rating' => $avgProfile,
            'total_reviews' => $totalReviews,
            'tier' => $tier,
        ])->save();
    }
}
