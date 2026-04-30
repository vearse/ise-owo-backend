<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobReview extends Model
{
    protected $fillable = [
        'job_id', 'customer_id', 'artisan_profile_id', 'artisan_service_id', 'service_id',
        'rating', 'comment', 'artisan_response', 'artisan_responded_at', 'is_published',
    ];

    protected function casts(): array
    {
        return [
            'artisan_responded_at' => 'datetime',
            'is_published' => 'boolean',
        ];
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
