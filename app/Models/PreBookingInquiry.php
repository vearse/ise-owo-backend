<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PreBookingInquiryStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class PreBookingInquiry extends Model
{
    protected $fillable = [
        'uuid',
        'customer_id',
        'artisan_id',
        'service_id',
        'service_category_id',
        'customer_area',
        'customer_lga_id',
        'status',
        'customer_exchange_count',
        'artisan_reply_count',
        'last_activity_at',
        'expires_at',
        'expiry_nudge_sent_at',
        'converted_job_id',
        'conversation_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => PreBookingInquiryStatus::class,
            'customer_exchange_count' => 'integer',
            'artisan_reply_count' => 'integer',
            'last_activity_at' => 'datetime',
            'expires_at' => 'datetime',
            'expiry_nudge_sent_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (PreBookingInquiry $inquiry): void {
            if (empty($inquiry->uuid)) {
                $inquiry->uuid = (string) Str::uuid();
            }
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function artisan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'artisan_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function serviceCategory(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    public function customerLga(): BelongsTo
    {
        return $this->belongsTo(Lga::class, 'customer_lga_id');
    }

    public function convertedJob(): BelongsTo
    {
        return $this->belongsTo(Job::class, 'converted_job_id');
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function messageFlags(): HasMany
    {
        return $this->hasMany(PreBookingMessageFlag::class);
    }

    public function isParticipant(int $userId): bool
    {
        return in_array($userId, [(int) $this->customer_id, (int) $this->artisan_id], true);
    }

    public function remainingCustomerExchanges(): int
    {
        $max = (int) config('pre_booking_chat.max_customer_exchanges', 3);

        return max(0, $max - (int) $this->customer_exchange_count);
    }

    public function isOpen(): bool
    {
        $status = $this->status instanceof PreBookingInquiryStatus
            ? $this->status
            : PreBookingInquiryStatus::from((string) $this->status);

        return in_array($status, [PreBookingInquiryStatus::Active, PreBookingInquiryStatus::Exhausted], true);
    }
}
