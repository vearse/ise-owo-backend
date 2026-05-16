<?php

namespace App\Models;

use App\Support\ApiUserFormatter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArtisanPortfolioPhoto extends Model
{
    protected $appends = [
        'photo_public_url',
    ];

    protected $fillable = [
        'artisan_profile_id',
        'artisan_service_id',
        'service_category_id',
        'photo_url',
        'caption',
        'sort_order',
        'is_visible',
    ];

    protected function casts(): array
    {
        return [
            'is_visible' => 'boolean',
        ];
    }

    public function artisanProfile(): BelongsTo
    {
        return $this->belongsTo(ArtisanProfile::class, 'artisan_profile_id');
    }

    public function serviceCategory(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    public function artisanService(): BelongsTo
    {
        return $this->belongsTo(ArtisanService::class, 'artisan_service_id');
    }

    public function getPhotoPublicUrlAttribute(): ?string
    {
        /** @var string|null $stored */
        $stored = $this->getRawOriginal('photo_url');

        return ApiUserFormatter::publicJobMediaUrl($stored);
    }
}
