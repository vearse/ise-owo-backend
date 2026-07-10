<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentReceipt extends Model
{
    protected $fillable = [
        'receipt_number',
        'job_id',
        'wallet_id',
        'wallet_transaction_id',
        'line_items',
        'total_kobo',
        'payment_method',
    ];

    protected function casts(): array
    {
        return [
            'line_items' => 'array',
            'total_kobo' => 'integer',
        ];
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function walletTransaction(): BelongsTo
    {
        return $this->belongsTo(WalletTransaction::class);
    }
}
