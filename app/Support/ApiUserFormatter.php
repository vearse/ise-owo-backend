<?php

namespace App\Support;

use App\Enums\JobStatus;
use App\Models\AppSetting;
use App\Models\Job;
use App\Models\User;
use App\Models\UserSetting;
use App\Services\Profile\UsernameService;
use App\Services\Artisan\ArtisanCashLimitService;
use App\Support\CustomerArtisanTierFilter;
use App\Support\FeesPromoFormatter;
use Illuminate\Support\Facades\Storage;

final class ApiUserFormatter
{
    /**
     * Turn a stored avatar value into a public URL for JSON responses.
     * Local files are stored as a path relative to the `public` disk (e.g. `avatars/1/abc.jpg`);
     * legacy rows may hold a full `http(s)` URL (e.g. Cloudinary) and are returned unchanged.
     */
    public static function publicAvatarUrl(?string $stored): ?string
    {
        if ($stored === null || $stored === '') {
            return null;
        }

        $stored = trim($stored);

        if (preg_match('#^https?://#i', $stored) !== 0) {
            return $stored;
        }

        $path = ltrim($stored, '/');
        if (str_starts_with($path, 'storage/')) {
            return asset($path);
        }

        return asset('storage/'.$path);
    }

    /**
     * Turn stored job (or other) media path + disk into a public URL for JSON clients.
     * Same rules as {@see publicAvatarUrl}: full `http(s)` paths are returned unchanged;
     * for the `public` disk, relative keys get an {@see asset()} URL so mobile apps always receive an absolute URL.
     * Other disks use {@see Storage::disk()} URL generation.
     */
    public static function publicJobMediaUrl(?string $path, ?string $disk = null): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        $path = trim($path);
        $disk = $disk === null || $disk === '' ? 'public' : $disk;

        if (preg_match('#^https?://#i', $path) !== 0) {
            return $path;
        }

        if ($disk === 'public') {
            $rel = ltrim($path, '/');
            if (str_starts_with($rel, 'storage/')) {
                return asset($rel);
            }

            return asset('storage/'.$rel);
        }

        return Storage::disk($disk)->url($path);
    }

    /**
     * @return array<string, mixed>
     */
    public static function toArray(User $user): array
    {
        $user->loadMissing(['artisanProfile', 'kyc']);

        $data = [
            'id' => $user->id,
            'name' => $user->name,
            'first_name' => $user->first_name,
            'middle_name' => $user->middle_name,
            'last_name' => $user->last_name,
            'username' => $user->username,
            'username_updated_at' => $user->username_updated_at?->toIso8601String(),
            ...UsernameService::changeMeta($user),
            'phone' => $user->phone,
            'email' => $user->email,
            'is_email_verified' => $user->email_verified_at !== null,
            'email_verified_at' => $user->email_verified_at?->toIso8601String(),
            'avatar' => self::publicAvatarUrl($user->avatar),
            'user_type' => $user->user_type->value,
            'is_phone_verified' => $user->is_phone_verified,
            'whatsapp_optin' => $user->whatsapp_optin,
            'whatsapp_number' => $user->whatsapp_number,
            'whatsapp_linked_at' => $user->whatsapp_linked_at?->toIso8601String(),
            'referral_code' => $user->referral_code,
            'referrals_count' => $user->referrals()->count(),
            'customer_completed_jobs_count' => Job::query()
                ->where('customer_id', $user->id)
                ->where('status', JobStatus::Completed)
                ->count(),
            'customer_booking_kyc_job_threshold' => AppSetting::getInt(
                AppSetting::KEY_CUSTOMER_BOOKING_KYC_JOB_THRESHOLD,
                1
            ),
            'can_configure_min_artisan_tier' => CustomerArtisanTierFilter::canConfigure($user),
            'code_of_conduct_publish_accept_count' => (int) ($user->code_of_conduct_publish_accept_count ?? 0),
            'code_of_conduct_artisan_accept_count' => (int) ($user->code_of_conduct_artisan_accept_count ?? 0),
            'code_of_conduct_customer_contact_accept_count' => (int) ($user->code_of_conduct_customer_contact_accept_count ?? 0),
            'code_of_conduct_artisan_contact_accept_count' => (int) ($user->code_of_conduct_artisan_contact_accept_count ?? 0),
            'code_of_conduct_showcase_accept_count' => (int) ($user->code_of_conduct_showcase_accept_count ?? 0),
            'code_of_conduct_required_acceptances' => AppSetting::getInt(
                AppSetting::KEY_CODE_OF_CONDUCT_REQUIRED_ACCEPTANCES,
                2
            ),
            'has_pin' => filled($user->pin_hash),
            'has_password' => filled($user->password),
            'require_pin_for_sensitive_actions' => (bool) ($user->require_pin_for_sensitive_actions ?? false),
            'pin_set_at' => $user->pin_set_at?->toIso8601String(),
        ];

        $data['fees_promo'] = app(FeesPromoFormatter::class)->forUser($user);

        UserSetting::initializeUserDefaults((int) $user->id);
        $data['preferences'] = UserSetting::mergedPreferencesForUser((int) $user->id);
        $data['notifications'] = UserSetting::mergedNotificationSettingsForUser((int) $user->id);
        $data['artisan_preferences'] = UserSetting::mergedArtisanPreferencesForUser((int) $user->id);

        if ($user->kyc) {
            $k = $user->kyc;
            $data['kyc'] = [
                'nin_verified' => $k->nin_verified,
                'nin_status' => $k->nin_status,
                'kyc_status' => $k->kyc_status,
            ];
        } else {
            $data['kyc'] = null;
        }

        if ($user->artisanProfile) {
            $p = $user->artisanProfile;
            $avatarFields = $p->publicAvatarFields();
            $data['display_avatar'] = $avatarFields['display_avatar'];
            $data['artisan_profile'] = [
                'id' => $p->id,
                'profile_status' => $p->profile_status,
                'whatsapp_number' => $p->whatsapp_number,
                'whatsapp_verified' => $p->whatsapp_verified,
                'bio' => $p->bio,
                'tier' => $p->tier,
                'average_rating' => $p->average_rating,
                'total_jobs' => $p->total_jobs,
                'preferred_catalog_service_id' => $p->preferred_catalog_service_id,
                'base_lga_id' => $p->base_lga_id,
                'base_state_id' => $p->base_state_id,
                'work_address' => $p->work_address,
                'brand_name' => $p->brand_name,
                'brand_photo_url' => $avatarFields['brand_photo_url'],
                'avatar_display_preference' => $avatarFields['avatar_display_preference'],
                'display_avatar' => $avatarFields['display_avatar'],
            ];
            $data['cash_limit'] = app(ArtisanCashLimitService::class)->summaryForProfile($p);
        } else {
            $data['artisan_profile'] = null;
            $data['display_avatar'] = self::publicAvatarUrl($user->avatar);
        }

        return $data;
    }
}
