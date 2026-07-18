<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArtisanCashFeeSettlementItem extends Model
{
    protected $fillable = [
        'settlement_id',
        'job_id',
        'service_fee_kobo',
    ];

    protected function casts(): array
    {
        return [
            'service_fee_kobo' => 'integer',
        ];
    }

    public function settlement(): BelongsTo
    {
        return $this->belongsTo(ArtisanCashFeeSettlement::class, 'settlement_id');
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }
}
