<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ShowcaseReactionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShowcaseReaction extends Model
{
    protected $fillable = [
        'showcase_video_id',
        'user_id',
        'type',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => ShowcaseReactionType::class,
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
