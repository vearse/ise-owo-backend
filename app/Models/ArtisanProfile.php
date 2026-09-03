<?php

namespace App\Models;

use App\Support\ApiUserFormatter;
use Database\Factories\ArtisanProfileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ArtisanProfile extends Model
{
    /** @use HasFactory<ArtisanProfileFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id', 'preferred_catalog_service_id', 'bio', 'years_experience', 'whatsapp_number',
        'whatsapp_verified', 'base_state_id', 'base_lga_id', 'coverage_lga_ids', 'profile_status',
        'rejection_reason', 'approved_at', 'approved_by',         'is_available', 'average_rating',
        'total_jobs', 'total_reviews', 'tier',
        'suspended_until', 'active_strike_count',
        'verification_submitted_at', 'verification_review_started_at', 'verification_reviewed_at',
        'verification_last_action', 'verification_admin_notes_internal', 'completeness_score',
        'guarantor_verification_status',
        'profile_submit_nudge_count', 'last_profile_submit_nudge_at',
        'work_address', 'brand_name',
        'brand_photo_url', 'avatar_display_preference',
    ];

    protected function casts(): array
    {
        return [
            'whatsapp_verified' => 'boolean',
            'is_available' => 'boolean',
            'coverage_lga_ids' => 'array',
            'approved_at' => 'datetime',
            'suspended_until' => 'datetime',
            'verification_submitted_at' => 'datetime',
            'verification_review_started_at' => 'datetime',
            'verification_reviewed_at' => 'datetime',
            'last_profile_submit_nudge_at' => 'datetime',
            'average_rating' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function preferredCatalogService(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'preferred_catalog_service_id');
    }

    public function baseState(): BelongsTo
    {
        return $this->belongsTo(State::class, 'base_state_id');
    }

    public function baseLga(): BelongsTo
    {
        return $this->belongsTo(Lga::class, 'base_lga_id');
    }

    public function approvedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function services(): HasMany
    {
        return $this->hasMany(ArtisanService::class, 'artisan_profile_id');
    }

    public function artisanTools(): HasMany
    {
        return $this->hasMany(ArtisanTool::class, 'artisan_profile_id');
    }

    public function certifications(): HasMany
    {
        return $this->hasMany(ArtisanCertification::class, 'artisan_profile_id');
    }

    public function guarantors(): HasMany
    {
        return $this->hasMany(ArtisanGuarantor::class, 'artisan_profile_id');
    }

    public function activeGuarantors(): HasMany
    {
        return $this->hasMany(ArtisanGuarantor::class, 'artisan_profile_id')
            ->whereNull('replaced_by_id');
    }

    public function portfolioPhotos(): HasMany
    {
        return $this->hasMany(ArtisanPortfolioPhoto::class, 'artisan_profile_id');
    }

    public function showcaseVideos(): HasMany
    {
        return $this->hasMany(ShowcaseVideo::class, 'artisan_profile_id');
    }

    public function favourites(): HasMany
    {
        return $this->hasMany(ArtisanFavourite::class, 'artisan_profile_id');
    }

    public function availability(): HasMany
    {
        return $this->hasMany(ArtisanAvailability::class, 'artisan_profile_id');
    }

    public function bankAccount(): HasOne
    {
        return $this->hasOne(ArtisanBankAccount::class, 'artisan_profile_id')
            ->orderByDesc('is_default')
            ->orderByDesc('id');
    }

    public function bankAccounts(): HasMany
    {
        return $this->hasMany(ArtisanBankAccount::class, 'artisan_profile_id');
    }

    public function earnings(): HasMany
    {
        return $this->hasMany(ArtisanEarning::class, 'artisan_profile_id');
    }

    public function jobReviews(): HasMany
    {
        return $this->hasMany(JobReview::class, 'artisan_profile_id');
    }

    /** Jobs where this profile's user is the assigned artisan. */
    public function jobsAsAssignedArtisan(): HasMany
    {
        return $this->hasMany(Job::class, 'artisan_id', 'user_id');
    }

    public function strikes(): HasMany
    {
        return $this->hasMany(ArtisanStrike::class);
    }

    public function isStrikeSuspended(): bool
    {
        return $this->profile_status === 'suspended'
            && $this->suspended_until
            && $this->suspended_until->isFuture();
    }

    /**
     * @return array<int, int>
     */
    public function coverageLgas(): array
    {
        return $this->coverage_lga_ids ?? [];
    }

    public function getActiveServicesCount(): int
    {
        return $this->services()->where('status', 'active')->count();
    }

    /** Effective preference: brand only when a brand photo exists. */
    public function resolvedAvatarDisplayPreference(): string
    {
        $pref = strtolower(trim((string) ($this->avatar_display_preference ?? 'live')));
        if ($pref === 'brand' && filled($this->brand_photo_url)) {
            return 'brand';
        }

        return 'live';
    }

    public function brandPhotoPublicUrl(): ?string
    {
        return ApiUserFormatter::publicAvatarUrl($this->brand_photo_url);
    }

    public function liveAvatarPublicUrl(): ?string
    {
        $this->loadMissing('user');

        return ApiUserFormatter::publicAvatarUrl($this->user?->avatar);
    }

    public function displayAvatarUrl(): ?string
    {
        if ($this->resolvedAvatarDisplayPreference() === 'brand') {
            return $this->brandPhotoPublicUrl();
        }

        return $this->liveAvatarPublicUrl();
    }

    /**
     * Public avatar payload. Prefer {@see display_avatar} / nested user.avatar (resolved)
     * for cards and headers; use live_avatar for the alternate “View Live photo” chip.
     *
     * @return array{brand_photo_url: ?string, avatar_display_preference: string, display_avatar: ?string, live_avatar: ?string}
     */
    public function publicAvatarFields(): array
    {
        return [
            'brand_photo_url' => $this->brandPhotoPublicUrl(),
            'avatar_display_preference' => $this->resolvedAvatarDisplayPreference(),
            'display_avatar' => $this->displayAvatarUrl(),
            'live_avatar' => $this->liveAvatarPublicUrl(),
        ];
    }

    /**
     * Nested user object for public artisan responses — avatar is the preferred face.
     *
     * @return array<string, mixed>|null
     */
    public function publicUserBrief(array $extra = []): ?array
    {
        $this->loadMissing('user');
        $user = $this->user;
        if (! $user) {
            return null;
        }

        $fields = $this->publicAvatarFields();

        return array_merge([
            'id' => $user->id,
            'name' => $user->name,
            'avatar' => $fields['display_avatar'],
            'live_avatar' => $fields['live_avatar'],
            'username' => $user->username,
        ], $extra);
    }
}
