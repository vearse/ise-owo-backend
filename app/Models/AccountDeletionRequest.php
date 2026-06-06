<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AccountDeletionReason;
use App\Enums\AccountDeletionRequestStatus;
use Illuminate\Database\Eloquent\Model;

class AccountDeletionRequest extends Model
{
    protected $fillable = [
        'phone',
        'email',
        'reason',
        'comments',
        'status',
        'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'reason' => AccountDeletionReason::class,
            'status' => AccountDeletionRequestStatus::class,
        ];
    }
}
