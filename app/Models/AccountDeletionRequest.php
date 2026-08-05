<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AccountDeletionCancellationReason;
use App\Enums\AccountDeletionReason;
use App\Enums\AccountDeletionRequestStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountDeletionRequest extends Model
{
    protected $fillable = [
        'user_id',
        'phone',
        'email',
        'reason',
        'comments',
        'status',
        'ip_address',
        'scheduled_deletion_at',
        'cancellation_reason',
        'processed_at',
        'processed_by_admin_id',
    ];

    protected function casts(): array
    {
        return [
            'reason' => AccountDeletionReason::class,
            'cancellation_reason' => AccountDeletionCancellationReason::class,
            'status' => AccountDeletionRequestStatus::class,
            'scheduled_deletion_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Admin, $this>
     */
    public function processedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'processed_by_admin_id');
    }
}
