<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ArtisanService extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'artisan_profile_id', 'service_id', 'service_category_id', 'price_type', 'price_amount', 'years_experience',
        'description', 'image_url', 'service_rating', 'service_jobs_count', 'status', 'is_hidden_from_customers', 'is_primary',
        'materials_included',
    ];

    protected function casts(): array
    {
        return [
            'price_amount' => 'decimal:2',
            'service_rating' => 'decimal:2',
            'is_primary' => 'boolean',
            'is_hidden_from_customers' => 'boolean',
        ];
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeVisibleToCustomers(Builder $query): Builder
    {
        return $query->where('is_hidden_from_customers', false);
    }

    public function artisanProfile(): BelongsTo
    {
        return $this->belongsTo(ArtisanProfile::class, 'artisan_profile_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    public function serviceCategory(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    public function jobReviews(): HasMany
    {
        return $this->hasMany(JobReview::class, 'artisan_service_id');
    }

    /** @return HasMany<ArtisanPortfolioPhoto, $this> */
    public function portfolioPhotos(): HasMany
    {
        return $this->hasMany(ArtisanPortfolioPhoto::class, 'artisan_service_id');
    }

    /** @return HasMany<ArtisanServicePackage, $this> */
    public function packages(): HasMany
    {
        return $this->hasMany(ArtisanServicePackage::class, 'artisan_service_id')->orderBy('sort_order');
    }
}
