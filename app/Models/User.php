<?php

namespace App\Models;

use App\Enums\UserType;
use App\Services\Auth\AuthService;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

#[Fillable([
    'name', 'first_name', 'middle_name', 'last_name', 'username', 'username_updated_at', 'phone', 'email', 'email_verified_at', 'password', 'avatar', 'user_type', 'is_active', 'is_phone_verified',
    'otp', 'otp_expires_at', 'otp_attempts', 'otp_last_sent_at', 'reset_otp', 'reset_otp_expires_at',
    'pin_hash', 'pin_set_at', 'require_pin_for_sensitive_actions',
    'pin_failed_attempts', 'pin_locked_at', 'password_failed_attempts', 'password_locked_at',
    'pin_reset_otp', 'pin_reset_otp_expires_at',
    'device_token', 'whatsapp_optin', 'whatsapp_number', 'whatsapp_linked_at',
    'referral_code', 'referred_by_user_id', 'referral_signup_count', 'free_booking_fees_used', 'free_withdrawals_used', 'last_seen_at', 'last_reengagement_notification_at', 'reengagement_milestone_sent',
])]
#[Hidden(['password', 'remember_token', 'otp', 'reset_otp', 'pin_hash', 'pin_reset_otp'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable, SoftDeletes;

    /**
     * Stored `name` is first+last for new data; reading prefers first_name + last_name so middle
     * never appears in the public label when structured names exist.
     */
    protected function name(): Attribute
    {
        return Attribute::make(
            get: function (?string $value, array $attributes): string {
                $first = trim((string) ($attributes['first_name'] ?? ''));
                $last = trim((string) ($attributes['last_name'] ?? ''));
                if ($first !== '' && $last !== '') {
                    return AuthService::composeDisplayName($first, $last);
                }

                return trim((string) ($value ?? ''));
            },
            set: fn (?string $value): array => ['name' => $value],
        );
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'pin_hash' => 'hashed',
            'is_active' => 'boolean',
            'is_phone_verified' => 'boolean',
            'email_verified_at' => 'datetime',
            'whatsapp_optin' => 'boolean',
            'require_pin_for_sensitive_actions' => 'boolean',
            'otp_expires_at' => 'datetime',
            'otp_last_sent_at' => 'datetime',
            'reset_otp_expires_at' => 'datetime',
            'whatsapp_linked_at' => 'datetime',
            'user_type' => UserType::class,
            'last_seen_at' => 'datetime',
            'last_reengagement_notification_at' => 'datetime',
            'pin_set_at' => 'datetime',
            'pin_locked_at' => 'datetime',
            'password_locked_at' => 'datetime',
            'pin_reset_otp_expires_at' => 'datetime',
            'code_of_conduct_publish_accepted_at' => 'datetime',
            'code_of_conduct_artisan_accepted_at' => 'datetime',
            'code_of_conduct_customer_contact_accepted_at' => 'datetime',
            'code_of_conduct_artisan_contact_accepted_at' => 'datetime',
            'code_of_conduct_showcase_accepted_at' => 'datetime',
            'username_updated_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            if (empty($user->referral_code)) {
                $user->referral_code = self::generateUniqueReferralCode();
            }
        });
    }

    public static function generateUniqueReferralCode(): string
    {
        do {
            $code = strtoupper(Str::random(8));
        } while (self::query()->where('referral_code', $code)->exists());

        return $code;
    }

    public function kyc(): HasOne
    {
        return $this->hasOne(UserKyc::class, 'user_id');
    }

    public function locations(): HasMany
    {
        return $this->hasMany(UserLocation::class, 'user_id');
    }

    /** @deprecated Use locations() */
    public function addresses(): HasMany
    {
        return $this->locations();
    }

    public function artisanProfile(): HasOne
    {
        return $this->hasOne(ArtisanProfile::class, 'user_id');
    }

    public function favouriteArtisans(): HasMany
    {
        return $this->hasMany(ArtisanFavourite::class, 'user_id');
    }

    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class);
    }

    public function jobsAsCustomer(): HasMany
    {
        return $this->hasMany(Job::class, 'customer_id');
    }

    public function recurringPlans(): HasMany
    {
        return $this->hasMany(RecurringPlan::class, 'customer_id');
    }

    public function jobsAsArtisan(): HasMany
    {
        return $this->hasMany(Job::class, 'artisan_id');
    }

    public function referredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_by_user_id');
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(User::class, 'referred_by_user_id');
    }

    public function plans(): HasMany
    {
        return $this->hasMany(Plan::class);
    }

    public function pushTokens(): HasMany
    {
        return $this->hasMany(UserPushToken::class);
    }

    public function trustedDevices(): HasMany
    {
        return $this->hasMany(TrustedDevice::class);
    }

    public function supportTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class);
    }

    public function supportSuggestions(): HasMany
    {
        return $this->hasMany(SupportSuggestion::class);
    }

    public function isArtisan(): bool
    {
        return $this->user_type === UserType::Artisan;
    }

    public function hasCompletedKyc(): bool
    {
        $kyc = $this->relationLoaded('kyc') ? $this->kyc : $this->kyc()->first();

        return $kyc && $kyc->kyc_status === 'approved';
    }

    public function getDefaultLocation(): ?UserLocation
    {
        return $this->locations()->where('is_default', true)->first()
            ?? $this->locations()->first();
    }
}
