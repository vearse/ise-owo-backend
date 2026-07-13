<?php

namespace App\Models;

use App\Enums\EscrowHoldType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EscrowHold extends Model
{
    protected $fillable = [
        'job_id',
        'job_payment_id',
        'wallet_id',
        'hold_type',
        'amount_kobo',
        'status',
        'release_at',
        'released_at',
    ];

    protected function casts(): array
    {
        return [
            'hold_type' => EscrowHoldType::class,
            'amount_kobo' => 'integer',
            'release_at' => 'datetime',
            'released_at' => 'datetime',
        ];
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    public function jobPayment(): BelongsTo
    {
        return $this->belongsTo(JobPayment::class);
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }
}
