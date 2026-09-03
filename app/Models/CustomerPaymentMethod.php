<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class CustomerPaymentMethod extends Model
{
    protected $fillable = [
        'uuid',
        'user_id',
        'driver',
        'authorization_code',
        'signature',
        'last4',
        'brand',
        'bank',
        'exp_month',
        'exp_year',
        'reusable',
        'is_default',
        'deactivated_at',
    ];

    protected function casts(): array
    {
        return [
            'authorization_code' => 'encrypted',
            'reusable' => 'boolean',
            'is_default' => 'boolean',
            'exp_month' => 'integer',
            'exp_year' => 'integer',
            'deactivated_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (CustomerPaymentMethod $method): void {
            if (empty($method->uuid)) {
                $method->uuid = (string) Str::uuid();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isActive(): bool
    {
        return $this->deactivated_at === null && $this->reusable;
    }
}
