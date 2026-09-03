<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ShowcaseReportStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShowcaseReport extends Model
{
    protected $fillable = [
        'showcase_video_id',
        'reporter_user_id',
        'reason',
        'status',
        'admin_notes',
        'reviewed_by',
        'reviewed_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => ShowcaseReportStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function showcaseVideo(): BelongsTo
    {
        return $this->belongsTo(ShowcaseVideo::class, 'showcase_video_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_user_id');
    }

    public function reviewedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'reviewed_by');
    }
}
