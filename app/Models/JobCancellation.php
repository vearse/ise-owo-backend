<?php

namespace App\Models;

use App\Enums\CancellationParty;
use App\Enums\CancellationReasonCode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobCancellation extends Model
{
    protected $fillable = [
        'job_id',
        'cancellation_reason',
        'cancellation_reason_code',
        'cancellation_note',
        'cancellation_party',
        'cancelled_at',
        'cancelled_by',
    ];

    protected function casts(): array
    {
        return [
            'cancelled_at' => 'datetime',
            'cancellation_party' => CancellationParty::class,
            'cancellation_reason_code' => CancellationReasonCode::class,
        ];
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    public function cancelledByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }
}
