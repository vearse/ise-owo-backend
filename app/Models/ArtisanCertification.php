<?php

namespace App\Models;

use App\Support\ApiUserFormatter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ArtisanCertification extends Model
{
    protected $appends = [
        'file_public_url',
    ];

    protected $fillable = [
        'artisan_profile_id',
        'artisan_service_id',
        'service_category_id',
        'title',
        'issuing_body',
        'issued_date',
        'expiry_date',
        'file_url',
        'file_type',
        'verification_status',
        'rejection_reason',
        'admin_review_note',
        'is_visible',
    ];

    protected function casts(): array
    {
        return [
            'issued_date' => 'date',
            'expiry_date' => 'date',
            'is_visible' => 'boolean',
        ];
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

    public function files(): HasMany
    {
        return $this->hasMany(ArtisanCertificationFile::class, 'artisan_certification_id')->orderBy('sort_order');
    }

    public function getFilePublicUrlAttribute(): ?string
    {
        /** @var string|null $stored */
        $stored = $this->getRawOriginal('file_url');

        return ApiUserFormatter::publicJobMediaUrl($stored);
    }
}
