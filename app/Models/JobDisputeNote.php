<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\JobDisputeNoteVisibility;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobDisputeNote extends Model
{
    protected $fillable = [
        'job_dispute_id', 'author_admin_id', 'author_user_id', 'body', 'visibility',
    ];

    protected function casts(): array
    {
        return [
            'visibility' => JobDisputeNoteVisibility::class,
        ];
    }

    public function dispute(): BelongsTo
    {
        return $this->belongsTo(JobDispute::class, 'job_dispute_id');
    }

    public function authorAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'author_admin_id');
    }

    public function authorUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_user_id');
    }
}
