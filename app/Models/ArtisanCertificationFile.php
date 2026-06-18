<?php

namespace App\Models;

use App\Support\ApiUserFormatter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArtisanCertificationFile extends Model
{
    protected $appends = [
        'file_public_url',
    ];

    protected $fillable = [
        'artisan_certification_id',
        'file_url',
        'file_type',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function certification(): BelongsTo
    {
        return $this->belongsTo(ArtisanCertification::class, 'artisan_certification_id');
    }

    public function getFilePublicUrlAttribute(): ?string
    {
        /** @var string|null $stored */
        $stored = $this->getRawOriginal('file_url');

        return ApiUserFormatter::publicJobMediaUrl($stored);
    }
}
