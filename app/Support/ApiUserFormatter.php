<?php

namespace App\Support;

use App\Models\User;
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
            'phone' => $user->phone,
            'email' => $user->email,
            'avatar' => self::publicAvatarUrl($user->avatar),
            'user_type' => $user->user_type->value,
            'is_phone_verified' => $user->is_phone_verified,
            'whatsapp_optin' => $user->whatsapp_optin,
            'whatsapp_number' => $user->whatsapp_number,
            'whatsapp_linked_at' => $user->whatsapp_linked_at?->toIso8601String(),
            'referral_code' => $user->referral_code,
            'referrals_count' => $user->referrals()->count(),
        ];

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
            ];
        } else {
            $data['artisan_profile'] = null;
        }

        return $data;
    }
}
