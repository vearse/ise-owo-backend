<?php

namespace App\Models;

use App\Enums\RefundRecordStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RefundRecord extends Model
{
    protected $fillable = [
        'job_id',
        'party',
        'rule_applied',
        'amounts',
        'status',
        'wallet_transaction_ids',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'amounts' => 'array',
            'wallet_transaction_ids' => 'array',
            'status' => RefundRecordStatus::class,
            'completed_at' => 'datetime',
        ];
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }
}
