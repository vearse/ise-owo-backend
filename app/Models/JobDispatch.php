<?php

namespace App\Models;

use App\Enums\HandshakeStatus;
use App\Enums\JobDispatchStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobDispatch extends Model
{
    protected $fillable = [
        'job_id',
        'artisan_id',
        'status',
        'sent_at',
        'responded_at',
        'expires_at',
        'rejection_reason',
        'offered_price',
        'offer_note',
        'offer_duration_hours',
        'offered_at',
        'handshake_pending_price',
        'handshake_status',
        'handshake_updated_at',
        'price_agreed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => JobDispatchStatus::class,
            'sent_at' => 'datetime',
            'responded_at' => 'datetime',
            'expires_at' => 'datetime',
            'offered_at' => 'datetime',
            'offered_price' => 'decimal:2',
            'offer_duration_hours' => 'decimal:2',
            'handshake_pending_price' => 'decimal:2',
            'handshake_status' => HandshakeStatus::class,
            'handshake_updated_at' => 'datetime',
            'price_agreed_at' => 'datetime',
        ];
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    public function artisan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'artisan_id');
    }
}
