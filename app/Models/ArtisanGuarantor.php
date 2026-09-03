<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ArtisanGuarantorStatus;
use App\Enums\ArtisanGuarantorType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ArtisanGuarantor extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'uuid',
        'artisan_profile_id',
        'linked_user_id',
        'first_name',
        'last_name',
        'phone_e164',
        'email',
        'guarantor_type',
        'relationship_note',
        'consent_confirmed_at',
        'status',
        'rejection_reason',
        'admin_review_note',
        'confirm_token_hash',
        'confirm_token_expires_at',
        'guarantor_confirmed_at',
        'guarantor_response',
        'guarantor_declined',
        'contacted_at',
        'reminder_sent_at',
        'reviewed_by',
        'reviewed_at',
        'replaced_by_id',
    ];

    protected function casts(): array
    {
        return [
            'guarantor_type' => ArtisanGuarantorType::class,
            'status' => ArtisanGuarantorStatus::class,
            'consent_confirmed_at' => 'datetime',
            'confirm_token_expires_at' => 'datetime',
            'guarantor_confirmed_at' => 'datetime',
            'guarantor_response' => 'array',
            'guarantor_declined' => 'boolean',
            'contacted_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ArtisanGuarantor $guarantor): void {
            if (empty($guarantor->uuid)) {
                $guarantor->uuid = (string) Str::uuid();
            }
        });
    }

    public function artisanProfile(): BelongsTo
    {
        return $this->belongsTo(ArtisanProfile::class, 'artisan_profile_id');
    }

    public function linkedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'linked_user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'reviewed_by');
    }

    public function replacedBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaced_by_id');
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function isActiveSlot(): bool
    {
        return $this->replaced_by_id === null && $this->deleted_at === null;
    }
}
