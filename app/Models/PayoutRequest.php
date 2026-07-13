<?php

namespace App\Models;

use App\Enums\PayoutRequestStatus;
use App\Enums\PayoutSpeed;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PayoutRequest extends Model
{
    protected $fillable = [
        'uuid',
        'artisan_profile_id',
        'wallet_id',
        'amount_kobo',
        'fee_kobo',
        'net_kobo',
        'speed',
        'scheduled_for',
        'status',
        'bank_snapshot',
        'failure_reason',
        'admin_actor_id',
        'processed_at',
        'idempotency_key',
        'requires_review',
    ];

    protected function casts(): array
    {
        return [
            'amount_kobo' => 'integer',
            'fee_kobo' => 'integer',
            'net_kobo' => 'integer',
            'speed' => PayoutSpeed::class,
            'status' => PayoutRequestStatus::class,
            'bank_snapshot' => 'array',
            'scheduled_for' => 'datetime',
            'processed_at' => 'datetime',
            'requires_review' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (PayoutRequest $model): void {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    public function artisanProfile(): BelongsTo
    {
        return $this->belongsTo(ArtisanProfile::class, 'artisan_profile_id');
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function adminActor(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'admin_actor_id');
    }
}
