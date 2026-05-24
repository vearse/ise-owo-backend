<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobReview extends Model
{
    protected $fillable = [
        'job_id', 'customer_id', 'artisan_profile_id', 'artisan_service_id', 'service_id',
        'service_category_id', 'rating', 'comment', 'artisan_response', 'artisan_responded_at', 'is_published',
    ];

    protected function casts(): array
    {
        return [
            'artisan_responded_at' => 'datetime',
            'is_published' => 'boolean',
        ];
    }

    /**
     * Match reviews filed under a service category directly or via the linked artisan service.
     */
    public function scopeInServiceCategory(Builder $query, int $categoryId): Builder
    {
        return $query->where(function (Builder $sub) use ($categoryId): void {
            $sub->where('service_category_id', $categoryId)
                ->orWhereHas('artisanService', fn (Builder $service) => $service->where('service_category_id', $categoryId));
        });
    }

    public static function resolveServiceCategoryId(Job $job, ?ArtisanService $artisanService = null): ?int
    {
        if ($job->service_category_id) {
            return (int) $job->service_category_id;
        }

        if ($artisanService?->service_category_id) {
            return (int) $artisanService->service_category_id;
        }

        if ($job->service_id) {
            $fromService = Service::query()->whereKey($job->service_id)->value('service_category_id');

            return $fromService ? (int) $fromService : null;
        }

        return null;
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class, 'job_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function artisanProfile(): BelongsTo
    {
        return $this->belongsTo(ArtisanProfile::class, 'artisan_profile_id');
    }

    public function artisanService(): BelongsTo
    {
        return $this->belongsTo(ArtisanService::class, 'artisan_service_id');
    }

    public function serviceCategory(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }
}
