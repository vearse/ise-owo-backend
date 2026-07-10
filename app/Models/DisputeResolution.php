<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DisputeResolution extends Model
{
    protected $fillable = [
        'job_dispute_id',
        'outcome',
        'customer_percent',
        'artisan_percent',
        'dispute_fee_kobo',
        'wallet_transaction_ids',
        'resolved_by_admin_id',
    ];

    protected function casts(): array
    {
        return [
            'wallet_transaction_ids' => 'array',
            'customer_percent' => 'integer',
            'artisan_percent' => 'integer',
            'dispute_fee_kobo' => 'integer',
        ];
    }

    public function dispute(): BelongsTo
    {
        return $this->belongsTo(JobDispute::class, 'job_dispute_id');
    }

    public function resolvedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'resolved_by_admin_id');
    }
}
