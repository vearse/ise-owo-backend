<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserType;
use App\Http\Controllers\Controller;
use App\Services\Artisan\ArtisanProfileService;
use App\Support\ApiUserFormatter;
use App\Support\PhoneValidation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function __construct(
        private ArtisanProfileService $artisanProfiles,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->unauthorized();
        }

        return response()->success(ApiUserFormatter::toArray($user->load(['artisanProfile', 'kyc'])));
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->unauthorized();
        }

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['nullable', 'email'],
            'avatar' => ['nullable', 'string', 'max:500'],
            'whatsapp_optin' => ['sometimes', 'boolean'],
            'whatsapp_number' => ['nullable', 'string', PhoneValidation::mobileInternational()],
        ]);

        if (array_key_exists('whatsapp_number', $data)) {
            $wa = $data['whatsapp_number'];
            $user->forceFill([
                'whatsapp_number' => $wa,
                'whatsapp_linked_at' => $wa ? now() : null,
            ]);
            unset($data['whatsapp_number']);

            if ($wa && $user->user_type === UserType::Artisan && $user->artisanProfile) {
                $this->artisanProfiles->setWhatsapp($user->artisanProfile, $wa);
            }
        }

        $user->fill($data)->save();

        return response()->success(ApiUserFormatter::toArray($user->fresh()->load(['artisanProfile', 'kyc'])), 'Profile updated.');
    }

    /**
     * Customer onboarding: sets role to artisan, creates profile if missing, saves base LGA coverage.
     */
    public function becomeArtisan(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->unauthorized();
        }

        if ($user->user_type !== UserType::User) {
            return response()->unprocessableEntity('Only customer accounts can complete this setup.');
        }

        $data = $request->validate([
            'state_id' => ['required', 'integer', 'exists:states,id'],
            'base_lga_id' => ['required', 'integer', 'exists:lgas,id'],
            'coverage_lga_ids' => ['nullable', 'array', 'max:5'],
            'coverage_lga_ids.*' => ['integer', 'exists:lgas,id'],
        ]);

        $user->user_type = UserType::Artisan;

        $profile = $user->artisanProfile ?? $user->artisanProfile()->create([
            'profile_status' => 'incomplete',
        ]);

        $this->artisanProfiles->setCoverage($profile, (int) $data['base_lga_id'], $data['coverage_lga_ids'] ?? []);

        $user->save();

        return response()->success(
            ApiUserFormatter::toArray($user->fresh()->load(['artisanProfile', 'kyc'])),
            'You are now set up as an artisan.'
        );
    }

    /**
     * Avatars are stored on the `public` disk under `storage/app/public/avatars/{user_id}/`.
     * Ensure `php artisan storage:link` has been run so `/storage/...` URLs resolve.
     */
    public function uploadAvatar(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user) {
            return response()->unauthorized();
        }

        $request->validate([
            'photo' => ['required', 'file', 'image', 'max:5120'],
        ]);

        // $upload = $cloudinary->uploadAvatar($request->file('photo'));

        $storedPath = $request->file('photo')->store("avatars/{$user->id}", 'public');

        $user->forceFill(['avatar' => $storedPath])->save();

        return response()->success(ApiUserFormatter::toArray($user->fresh()->load(['artisanProfile', 'kyc'])), 'Avatar updated.');
    }

    public function switchRole(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->unauthorized();
        }

        $data = $request->validate([
            'user_type' => ['required', 'in:user,artisan'],
        ]);

        $type = UserType::from($data['user_type']);

        if ($type === UserType::Artisan && $user->user_type === UserType::User && ! $user->artisanProfile) {
            return response()->unprocessableEntity(
                'Complete the Become an Artisan flow to add your location before switching role.'
            );
        }

        $user->user_type = $type;
        $user->save();

        return response()->success(ApiUserFormatter::toArray($user->fresh()->load(['artisanProfile', 'kyc'])), 'Role updated.');
    }
}
