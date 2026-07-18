<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ArtisanCashFeeSettlement extends Model
{
    protected $fillable = [
        'uuid',
        'artisan_profile_id',
        'job_count',
        'gross_service_fee_kobo',
        'discount_percent',
        'discount_kobo',
        'payable_kobo',
        'payment_source',
        'wallet_transaction_id',
        'paystack_reference',
        'status',
        'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'job_count' => 'integer',
            'gross_service_fee_kobo' => 'integer',
            'discount_percent' => 'decimal:2',
            'discount_kobo' => 'integer',
            'payable_kobo' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $settlement): void {
            if (! $settlement->uuid) {
                $settlement->uuid = (string) Str::uuid();
            }
        });
    }

    public function artisanProfile(): BelongsTo
    {
        return $this->belongsTo(ArtisanProfile::class);
    }

    public function walletTransaction(): BelongsTo
    {
        return $this->belongsTo(WalletTransaction::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ArtisanCashFeeSettlementItem::class, 'settlement_id');
    }
}
