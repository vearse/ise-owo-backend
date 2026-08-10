<?php

namespace App\Http\Controllers\Api\V1\Artisan;

use App\Enums\UserType;
use App\Http\Controllers\Controller;
use App\Models\ArtisanProfile;
use App\Models\UserSetting;
use App\Services\Artisan\ArtisanJobCompletionStatsService;
use App\Services\Artisan\ArtisanProfileService;
use App\Services\Artisan\ArtisanReadinessService;
use App\Services\Artisan\ArtisanServiceService;
use App\Services\Audit\UserActivityLogger;
use App\Services\Kyc\KycService;
use App\Support\ApiUserFormatter;
use App\Support\PhoneValidation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ArtisanProfileController extends Controller
{
    public function __construct(
        private ArtisanProfileService $profiles,
        private ArtisanJobCompletionStatsService $jobCompletionStats,
        private ArtisanReadinessService $readiness,
        private ArtisanServiceService $artisanServices,
        private KycService $kyc,
        private UserActivityLogger $activityLog,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || $user->user_type !== UserType::Artisan) {
            return response()->forbidden('Artisan account required.');
        }

        $profile = $this->jobCompletionStats->applyCountsQuery(ArtisanProfile::query())
            ->firstOrCreate(
                ['user_id' => $user->id],
                ['profile_status' => 'incomplete']
            );
        $profile = $this->jobCompletionStats->applyCountsQuery(ArtisanProfile::query())
            ->with(['preferredCatalogService', 'baseLga', 'baseState'])
            ->whereKey($profile->id)
            ->firstOrFail();
        $this->artisanServices->syncProfileYearsExperience($profile);
        $profile->refresh();
        $report = $this->readiness->getReadinessReport($profile);
        $this->jobCompletionStats->appendToProfile($profile);

        return response()->success([
            'user' => ApiUserFormatter::toArray($user->load(['artisanProfile', 'kyc'])),
            'readiness' => $report->toArray(),
            'artisan_profile' => $profile,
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
            'avatar_display_preference' => ['sometimes', 'string', 'in:live,brand'],
            'face_photo' => ['nullable', 'string', 'max:500'],
            'is_available' => ['sometimes', 'boolean'],
            'artisan_preferences' => ['sometimes', 'array'],
            'artisan_preferences.hidden_from_discovery' => ['sometimes', 'boolean'],
            'artisan_preferences.highlight_same_day_service' => ['sometimes', 'boolean'],
            'artisan_preferences.default_quote_template' => ['nullable', 'string', 'max:5000'],
            'artisan_preferences.show_starting_price_on_profile' => ['sometimes', 'boolean'],
            'artisan_preferences.materials_default' => ['sometimes', 'string', 'in:discuss,customer,artisan'],
            'artisan_preferences.prompt_review_request_after_job' => ['sometimes', 'boolean'],
            // 'avatar' => ['nullable', 'string', 'max:500'],
        ]);

        if (isset($data['artisan_preferences']) && is_array($data['artisan_preferences'])) {
            $ap = $data['artisan_preferences'];
            $patch = [];
            if (array_key_exists('hidden_from_discovery', $ap)) {
                $patch['hidden_from_discovery'] = (bool) $ap['hidden_from_discovery'];
            }
            if (array_key_exists('highlight_same_day_service', $ap)) {
                $patch['highlight_same_day_service'] = (bool) $ap['highlight_same_day_service'];
            }
            if (array_key_exists('default_quote_template', $ap)) {
                $t = $ap['default_quote_template'];
                $patch['default_quote_template'] = $t !== null && trim((string) $t) !== '' ? trim((string) $t) : null;
            }
            if (array_key_exists('show_starting_price_on_profile', $ap)) {
                $patch['show_starting_price_on_profile'] = (bool) $ap['show_starting_price_on_profile'];
            }
            if (array_key_exists('materials_default', $ap)) {
                $patch['materials_default'] = (string) $ap['materials_default'];
            }
            if (array_key_exists('prompt_review_request_after_job', $ap)) {
                $patch['prompt_review_request_after_job'] = (bool) $ap['prompt_review_request_after_job'];
            }
            if ($patch !== []) {
                UserSetting::mergeArtisanPreferences((int) $user->id, $patch);
            }
            unset($data['artisan_preferences']);
        }

        // if (isset($data['avatar'])) {
        //     $user->forceFill(['avatar' => $data['avatar']])->save();
        // }

        $profile = $this->profiles->updateProfile($user, $data);

        $this->activityLog->log($user, 'artisan_profile.updated', $profile, [
            'fields' => array_keys($data),
        ], $request);

        return response()->success([
            'artisan_profile' => array_merge(
                $profile->only([
                    'id', 'bio', 'years_experience', 'profile_status', 'is_available', 'work_address', 'brand_name',
                ]),
                $profile->publicAvatarFields(),
            ),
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

        $this->activityLog->log($user, 'artisan_profile.coverage_updated', $profile->fresh(), [
            'base_lga_id' => (int) $data['base_lga_id'],
        ], $request);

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

        $this->activityLog->log($user, 'artisan_profile.services_synced', $profile, [
            'service_count' => count($data['services']),
        ], $request);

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

        $this->activityLog->log($user, 'artisan_profile.whatsapp_updated', $profile, null, $request);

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

        $this->activityLog->log($user, 'artisan_profile.nin_verified', $user, [
            'status' => $dto->ninVerificationStatus,
        ], $request);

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

        $this->activityLog->log($user, 'artisan_profile.submitted_for_review', $profile, null, $request);

        return response()->success(null, 'Profile submitted for review.');
    }
}
