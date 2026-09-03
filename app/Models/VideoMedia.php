<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\VideoMediaStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

class VideoMedia extends Model
{
    protected $table = 'video_media';

    protected $fillable = [
        'uuid',
        'uploaded_by',
        'context',
        'driver',
        'remote_id',
        'playback_url',
        'thumbnail_url',
        'status',
        'bytes',
        'duration_seconds',
        'metadata',
        'subject_type',
        'subject_id',
    ];

    protected static function booted(): void
    {
        static::creating(static function (VideoMedia $row): void {
            if ($row->uuid === null || $row->uuid === '') {
                $row->uuid = Str::uuid()->toString();
            }
        });
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'status' => VideoMediaStatus::class,
        ];
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
