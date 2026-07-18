<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ConversationStatus;
use App\Enums\ConversationType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Conversation extends Model
{
    protected $fillable = [
        'uuid',
        'type',
        'job_id',
        'pre_booking_inquiry_id',
        'recurring_occurrence_id',
        'customer_id',
        'artisan_id',
        'status',
        'customer_unread',
        'artisan_unread',
        'last_message_at',
        'closed_at',
        'wind_down_until',
    ];

    protected function casts(): array
    {
        return [
            'type' => ConversationType::class,
            'status' => ConversationStatus::class,
            'customer_unread' => 'integer',
            'artisan_unread' => 'integer',
            'last_message_at' => 'datetime',
            'closed_at' => 'datetime',
            'wind_down_until' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Conversation $conversation): void {
            if (empty($conversation->uuid)) {
                $conversation->uuid = (string) Str::uuid();
            }
        });
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    public function preBookingInquiry(): BelongsTo
    {
        return $this->belongsTo(PreBookingInquiry::class, 'pre_booking_inquiry_id');
    }

    public function recurringOccurrence(): BelongsTo
    {
        return $this->belongsTo(RecurringOccurrence::class, 'recurring_occurrence_id');
    }

    public function isPreBooking(): bool
    {
        $type = $this->type instanceof ConversationType
            ? $this->type
            : ConversationType::tryFrom((string) $this->type);

        return $type === ConversationType::PreBooking;
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function artisan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'artisan_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function key(): HasOne
    {
        return $this->hasOne(ConversationKey::class);
    }

    public function isParticipant(int $userId): bool
    {
        return in_array($userId, [(int) $this->customer_id, (int) $this->artisan_id], true);
    }

    public function unreadForUser(int $userId): int
    {
        if ((int) $this->customer_id === $userId) {
            return (int) $this->customer_unread;
        }

        if ((int) $this->artisan_id === $userId) {
            return (int) $this->artisan_unread;
        }

        return 0;
    }

    /**
     * @param  Builder<Conversation>  $query
     * @return Builder<Conversation>
     */
    public function scopeActiveForUser(Builder $query, int $userId): Builder
    {
        return $query
            ->where(fn (Builder $q) => $q
                ->where('customer_id', $userId)
                ->orWhere('artisan_id', $userId))
            ->whereIn('status', [
                ConversationStatus::Active->value,
                ConversationStatus::Closed->value,
            ])
            ->orderByDesc('last_message_at');
    }
}
