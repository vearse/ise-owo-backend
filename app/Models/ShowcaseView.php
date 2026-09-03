<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShowcaseView extends Model
{
    protected $fillable = [
        'showcase_video_id',
        'user_id',
        'session_key',
        'started_at',
        'completed',
        'watch_ms',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'completed' => 'boolean',
        ];
    }

    public function showcaseVideo(): BelongsTo
    {
        return $this->belongsTo(ShowcaseVideo::class, 'showcase_video_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
