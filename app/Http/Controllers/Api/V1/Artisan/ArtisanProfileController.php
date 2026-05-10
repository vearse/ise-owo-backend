<?php

namespace App\Http\Controllers\Api\V1\Artisan;

use App\Enums\UserType;
use App\Http\Controllers\Controller;
use App\Models\ArtisanProfile;
use App\Services\Artisan\ArtisanProfileService;
use App\Services\Artisan\ArtisanReadinessService;
use App\Services\Artisan\ArtisanServiceService;
use App\Services\Kyc\KycService;
use App\Support\ApiUserFormatter;
use App\Support\PhoneValidation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ArtisanProfileController extends Controller
{
    public function __construct(
        private ArtisanProfileService $profiles,
        private ArtisanReadinessService $readiness,
        private ArtisanServiceService $artisanServices,
        private KycService $kyc,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || $user->user_type !== UserType::Artisan) {
            return response()->forbidden('Artisan account required.');
        }

        $profile = ArtisanProfile::query()->firstOrCreate(
            ['user_id' => $user->id],
            ['profile_status' => 'incomplete']
        );
        $report = $this->readiness->getReadinessReport($profile->fresh());

        return response()->success([
            'user' => ApiUserFormatter::toArray($user->load(['artisanProfile', 'kyc'])),
            'readiness' => $report->toArray(),
            'artisan_profile' => $profile->load(['preferredCatalogService', 'baseLga', 'baseState']),
        ]);
    }

    public function completion(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || $user->user_type !== UserType::Artisan) {
            return response()->forbidden('Artisan account required.');
        }

        return response()->success($this->profiles->completion($user));
    }

    public function readiness(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || $user->user_type !== UserType::Artisan) {
            return response()->forbidden('Artisan account required.');
        }
        $profile = ArtisanProfile::query()->firstOrCreate(
            ['user_id' => $user->id],
            ['profile_status' => 'incomplete']
        );

        return response()->success($this->readiness->getReadinessReport($profile->fresh())->toArray());
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || $user->user_type !== UserType::Artisan) {
            return response()->forbidden('Artisan account required.');
        }

        $data = $request->validate([
            'bio' => ['nullable', 'string', 'max:2000'],
            'years_experience' => ['nullable', 'integer', 'min:0', 'max:80'],
            'work_address' => ['nullable', 'string', 'max:500'],
            'brand_name' => ['nullable', 'string', 'max:120'],
            'face_photo' => ['nullable', 'string', 'max:500'],
            'is_available' => ['sometimes', 'boolean'],
            // 'avatar' => ['nullable', 'string', 'max:500'],
        ]);

        // if (isset($data['avatar'])) {
        //     $user->forceFill(['avatar' => $data['avatar']])->save();
        // }

        $profile = $this->profiles->updateProfile($user, $data);

        return response()->success([
            'artisan_profile' => $profile->only([
                'id', 'bio', 'years_experience', 'profile_status', 'is_available', 'work_address', 'brand_name',
            ]),
            'user' => ApiUserFormatter::toArray($user->fresh()->load(['artisanProfile', 'kyc'])),
        ], 'Profile updated.');
    }

    public function coverage(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || $user->user_type !== UserType::Artisan) {
            return response()->forbidden('Artisan account required.');
        }

        $data = $request->validate([
            'base_lga_id' => ['required', 'integer', 'exists:lgas,id'],
            'coverage_lga_ids' => ['nullable', 'array', 'max:5'],
            'coverage_lga_ids.*' => ['integer', 'exists:lgas,id'],
        ]);

        $profile = $user->artisanProfile ?? $user->artisanProfile()->create(['profile_status' => 'incomplete']);
        $this->profiles->setCoverage($profile, (int) $data['base_lga_id'], $data['coverage_lga_ids'] ?? []);

        return response()->success($profile->fresh(['baseLga', 'baseState']), 'Coverage updated.');
    }

    public function syncServices(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || $user->user_type !== UserType::Artisan) {
            return response()->forbidden('Artisan account required.');
        }

        $profile = $user->artisanProfile;
        if (! $profile) {
            return response()->badRequest('Create artisan profile first.');
        }

        $data = $request->validate([
            'services' => ['required', 'array', 'min:1'],
            'services.*.service_id' => ['required', 'integer', 'exists:services,id'],
            'services.*.price_type' => ['nullable', 'in:hourly,fixed,negotiable'],
            'services.*.price_amount' => ['nullable', 'numeric'],
        ]);

        $this->artisanServices->syncFromRequest($profile, $data['services']);

        return response()->success(null, 'Services updated.');
    }

    public function whatsapp(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || $user->user_type !== UserType::Artisan) {
            return response()->forbidden('Artisan account required.');
        }

        $data = $request->validate([
            'whatsapp_number' => ['required', 'string', PhoneValidation::mobileInternational()],
        ]);

        $profile = $user->artisanProfile ?? $user->artisanProfile()->create([
            'profile_status' => 'incomplete',
        ]);

        $this->profiles->setWhatsapp($profile, $data['whatsapp_number']);

        return response()->success(null, 'WhatsApp number saved.');
    }

    public function verifyNin(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || $user->user_type !== UserType::Artisan) {
            return response()->forbidden('Artisan account required.');
        }

        $data = $request->validate([
            'nin' => ['required', 'digits:11'],
        ]);

        $dto = $this->kyc->verifyNin($user, $data['nin']);

        return response()->success([
            'success' => $dto->success,
            'nin_verification_status' => $dto->ninVerificationStatus,
            'message' => $dto->message,
        ], $dto->message);
    }

    public function submitReview(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || $user->user_type !== UserType::Artisan) {
            return response()->forbidden('Artisan account required.');
        }

        $profile = $user->artisanProfile;
        if (! $profile) {
            return response()->badRequest('No artisan profile.');
        }

        $this->profiles->submitForReview($profile);

        return response()->success(null, 'Profile submitted for review.');
    }
}
