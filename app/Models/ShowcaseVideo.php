<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ShowcaseVideoStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ShowcaseVideo extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'uuid',
        'artisan_profile_id',
        'video_media_id',
        'artisan_service_id',
        'caption',
        'location_label',
        'is_before_after',
        'status',
        'visibility',
        'published_at',
        'expires_at',
        'archived_at',
        'originally_showcase',
        'views_count',
        'unique_viewers_count',
        'completions_count',
        'likes_count',
        'fires_count',
        'bookings_started_count',
        'bookings_completed_count',
        'moderated_at',
        'moderated_by',
        'moderation_reason',
    ];

    protected static function booted(): void
    {
        static::creating(static function (ShowcaseVideo $row): void {
            if ($row->uuid === null || $row->uuid === '') {
                $row->uuid = Str::uuid()->toString();
            }
        });
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_before_after' => 'boolean',
            'originally_showcase' => 'boolean',
            'status' => ShowcaseVideoStatus::class,
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
            'archived_at' => 'datetime',
            'moderated_at' => 'datetime',
        ];
    }

    public function artisanProfile(): BelongsTo
    {
        return $this->belongsTo(ArtisanProfile::class, 'artisan_profile_id');
    }

    public function videoMedia(): BelongsTo
    {
        return $this->belongsTo(VideoMedia::class, 'video_media_id');
    }

    public function artisanService(): BelongsTo
    {
        return $this->belongsTo(ArtisanService::class, 'artisan_service_id');
    }

    public function views(): HasMany
    {
        return $this->hasMany(ShowcaseView::class, 'showcase_video_id');
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(ShowcaseReaction::class, 'showcase_video_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(ShowcaseReport::class, 'showcase_video_id');
    }

    public function moderatedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'moderated_by');
    }

    /** @param  Builder<ShowcaseVideo>  $query */
    public function scopeActiveShowcases(Builder $query): Builder
    {
        return $query->where('status', ShowcaseVideoStatus::Active);
    }

    /** @param  Builder<ShowcaseVideo>  $query */
    public function scopePortfolioVideos(Builder $query): Builder
    {
        return $query->where('status', ShowcaseVideoStatus::Portfolio);
    }
}
