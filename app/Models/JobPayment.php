<?php

namespace App\Models;

use App\Enums\JobEscrowStatus;
use App\Enums\JobPaymentMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobPayment extends Model
{
    protected $fillable = [
        'job_id',
        'customer_wallet_id',
        'payment_method',
        'escrow_status',
        'service_amount_kobo',
        'booking_fee_kobo',
        'booking_fee_waived',
        'deposit_kobo',
        'deposit_held_kobo',
        'captured_kobo',
        'platform_fee_kobo',
        'booking_fee_percent',
        'deposit_percent',
        'platform_fee_percent',
        'fee_config_version',
        'held_at',
        'captured_at',
        'released_at',
        'cash_service_fee_settled_at',
        'cash_service_fee_settlement_id',
    ];

    protected function casts(): array
    {
        return [
            'payment_method' => JobPaymentMethod::class,
            'escrow_status' => JobEscrowStatus::class,
            'service_amount_kobo' => 'integer',
            'booking_fee_kobo' => 'integer',
            'booking_fee_waived' => 'boolean',
            'deposit_kobo' => 'integer',
            'deposit_held_kobo' => 'integer',
            'captured_kobo' => 'integer',
            'platform_fee_kobo' => 'integer',
            'booking_fee_percent' => 'decimal:2',
            'deposit_percent' => 'decimal:2',
            'platform_fee_percent' => 'decimal:2',
            'held_at' => 'datetime',
            'captured_at' => 'datetime',
            'released_at' => 'datetime',
            'cash_service_fee_settled_at' => 'datetime',
        ];
    }

    public function cashServiceFeeSettlement(): BelongsTo
    {
        return $this->belongsTo(ArtisanCashFeeSettlement::class, 'cash_service_fee_settlement_id');
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    public function customerWallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class, 'customer_wallet_id');
    }

    public function escrowHolds(): HasMany
    {
        return $this->hasMany(EscrowHold::class);
    }
}
