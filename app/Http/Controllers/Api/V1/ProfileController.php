<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\DirectUploadContext;
use App\Enums\UserType;
use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\User;
use App\Models\UserSetting;
use App\Rules\StrongPassword;
use App\Rules\UsernameFormatRule;
use App\Services\Artisan\ArtisanProfileService;
use App\Services\Audit\UserActivityLogger;
use App\Services\Auth\AuthService;
use App\Services\Auth\EmailVerificationService;
use App\Services\Profile\UsernameService;
use App\Services\Media\DirectUploadConfirmationService;
use App\Support\ApiUserFormatter;
use App\Support\CustomerArtisanTierFilter;
use App\Support\PhoneValidation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function __construct(
        private ArtisanProfileService $artisanProfiles,
        private DirectUploadConfirmationService $directUploads,
        private AuthService $auth,
        private EmailVerificationService $emailVerification,
        private UsernameService $usernames,
        private UserActivityLogger $activityLog,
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

        if ($request->filled('email') && is_string($request->input('email'))) {
            $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        }
        if ($request->filled('username') && is_string($request->input('username'))) {
            $request->merge(['username' => strtolower(trim((string) $request->input('username')))]);
        }

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'first_name' => ['sometimes', 'string', 'max:120'],
            'middle_name' => ['nullable', 'string', 'max:120'],
            'last_name' => ['sometimes', 'string', 'max:120'],
            'username' => ['sometimes', 'string', 'max:30', new UsernameFormatRule],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'avatar' => ['nullable', 'string', 'max:500'],
            'whatsapp_optin' => ['sometimes', 'boolean'],
            'whatsapp_number' => ['nullable', 'string', PhoneValidation::mobileInternational()],
            'preferences' => ['sometimes', 'array'],
            'preferences.choose_artisan' => ['sometimes', 'boolean'],
            'preferences.reveal_phone_to_assigned_artisan' => ['sometimes', 'boolean'],
            'preferences.chat_only_contact' => ['sometimes', 'boolean'],
            'preferences.min_artisan_tier' => ['sometimes', 'string', 'in:starter,experience,trusted'],
            'notifications' => ['sometimes', 'array'],
            'notifications.job_lifecycle' => ['sometimes', 'boolean'],
            'notifications.quotes_offers' => ['sometimes', 'boolean'],
            'notifications.reviews' => ['sometimes', 'boolean'],
            'notifications.promos_referrals' => ['sometimes', 'boolean'],
            'notifications.showcase' => ['sometimes', 'boolean'],
        ]);

        $structuralNameTouched = isset($data['first_name']) || isset($data['last_name']) || array_key_exists('middle_name', $data);
        if ($structuralNameTouched) {
            $first = $data['first_name'] ?? $user->first_name;
            $last = $data['last_name'] ?? $user->last_name;
            $middle = array_key_exists('middle_name', $data) ? $data['middle_name'] : $user->middle_name;
            if ($first === null || trim((string) $first) === '' || $last === null || trim((string) $last) === '') {
                throw ValidationException::withMessages([
                    'first_name' => ['Provide both first and last name when editing name fields.'],
                ]);
            }
            $middleNorm = $middle !== null && trim((string) $middle) !== '' ? trim((string) $middle) : null;
            $data['first_name'] = trim((string) $first);
            $data['last_name'] = trim((string) $last);
            $data['middle_name'] = $middleNorm;
            $data['name'] = AuthService::composeDisplayName($data['first_name'], $data['last_name']);
        }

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

        if (isset($data['notifications']) && is_array($data['notifications'])) {
            $nPatch = [];
            foreach (['job_lifecycle', 'quotes_offers', 'reviews', 'promos_referrals', 'showcase'] as $k) {
                if (array_key_exists($k, $data['notifications'])) {
                    $nPatch[$k] = (bool) $data['notifications'][$k];
                }
            }
            if ($nPatch !== []) {
                UserSetting::mergeNotificationSettings((int) $user->id, $nPatch);
            }
            unset($data['notifications']);
        }

        if (isset($data['preferences']) && is_array($data['preferences'])) {
            $patch = [];
            foreach (['choose_artisan', 'reveal_phone_to_assigned_artisan', 'chat_only_contact', 'browse_as_customer'] as $k) {
                if (array_key_exists($k, $data['preferences'])) {
                    $patch[$k] = (bool) $data['preferences'][$k];
                }
            }
            if (array_key_exists('min_artisan_tier', $data['preferences'])) {
                if (! CustomerArtisanTierFilter::canConfigure($user)) {
                    throw ValidationException::withMessages([
                        'preferences.min_artisan_tier' => [
                            'Verify your NIN and complete more than 5 jobs before choosing a minimum artisan tier.',
                        ],
                    ]);
                }
                $patch['min_artisan_tier'] = strtolower((string) $data['preferences']['min_artisan_tier']);
            }
            if ($patch !== []) {
                if (isset($patch['browse_as_customer']) && $user->user_type !== UserType::Artisan) {
                    unset($patch['browse_as_customer']);
                }
                if (isset($patch['chat_only_contact']) && $patch['chat_only_contact'] === false) {
                    unset($patch['chat_only_contact']);
                }
                if ($patch !== []) {
                    UserSetting::mergePreferences((int) $user->id, $patch);
                }
            }
            unset($data['preferences']);
        }

        if (array_key_exists('username', $data)) {
            $this->usernames->applyChange($user, (string) $data['username']);
            unset($data['username']);
        }

        if (array_key_exists('email', $data)) {
            $incoming = $data['email'] !== null ? strtolower(trim((string) $data['email'])) : null;
            if ($incoming === '') {
                $incoming = null;
            }
            $current = $user->email !== null ? strtolower(trim((string) $user->email)) : null;
            if ($incoming !== null && $incoming !== $current) {
                $taken = User::query()
                    ->whereRaw('LOWER(email) = ?', [$incoming])
                    ->where('id', '!=', $user->id)
                    ->exists();
                if ($taken) {
                    throw ValidationException::withMessages([
                        'email' => ['This email is already in use.'],
                    ]);
                }
            }
            if ($incoming !== $current) {
                $data['email_verified_at'] = null;
            }
            $data['email'] = $incoming;
        }

        $user->fill($data)->save();

        UserSetting::initializeUserDefaults((int) $user->id);

        if ($user->wasChanged()) {
            $this->activityLog->log($user, 'profile.updated', $user, [
                'changed' => array_keys($user->getChanges()),
            ], $request);
        }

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
            'work_address' => ['required', 'string', 'min:10', 'max:500'],
            'brand_name' => ['nullable', 'string', 'max:120'],
        ]);

        $user->user_type = UserType::Artisan;

        $profile = $user->artisanProfile ?? $user->artisanProfile()->create([
            'profile_status' => 'incomplete',
        ]);

        $this->artisanProfiles->setCoverage($profile, (int) $data['base_lga_id'], $data['coverage_lga_ids'] ?? []);

        $brandRaw = isset($data['brand_name']) ? trim((string) $data['brand_name']) : '';
        $profile->forceFill([
            'work_address' => mb_substr(trim($data['work_address']), 0, 500),
            'brand_name' => $brandRaw !== '' ? mb_substr($brandRaw, 0, 120) : null,
        ])->save();

        $user->save();

        $this->activityLog->log($user, 'profile.become_artisan', $profile, null, $request);

        return response()->success(
            ApiUserFormatter::toArray($user->fresh()->load(['artisanProfile', 'kyc'])),
            'You are now set up as an artisan.'
        );
    }

    /** Confirm a Cloudinary preset upload ({@see DirectUploadContext::ProfileAvatar}). */
    public function uploadAvatar(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user) {
            return response()->unauthorized();
        }

        $payload = $request->validate([
            'public_id' => ['required', 'string', 'max:512'],
            'secure_url' => ['required', 'url', 'max:2048'],
            'bytes' => ['required', 'integer', 'min:1'],
            'resource_type' => ['required', 'string', 'in:image,raw'],
            'format' => ['required', 'string', 'max:64'],
        ]);

        $result = $this->directUploads->confirm($user, array_merge($payload, [
            'context' => DirectUploadContext::ProfileAvatar->value,
        ]), $request->header('Idempotency-Key'));

        $this->activityLog->log($user, 'profile.avatar_updated', $user, null, $request);

        /** @phpstan-ignore offsetAccess.nonOffsetAccessible */
        return response()->success(
            $result['user'] ?? ApiUserFormatter::toArray($user->fresh()->load(['artisanProfile', 'kyc'])),
            'Avatar updated.'
        );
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
        $user->loadMissing('artisanProfile');

        UserSetting::initializeUserDefaults((int) $user->id);

        if ($type === UserType::User) {
            if ($user->user_type === UserType::Artisan && $user->artisanProfile) {
                UserSetting::mergePreferences((int) $user->id, ['browse_as_customer' => true]);

                $fresh = $user->fresh()->load(['artisanProfile', 'kyc']);
                $this->activityLog->log($fresh, 'profile.shell_switched', $user, [
                    'browse_as_customer' => true,
                    'user_type' => UserType::Artisan->value,
                ], $request);

                return response()->success(ApiUserFormatter::toArray($fresh), 'Showing customer workspace.');
            }

            if ($user->user_type === UserType::Artisan) {
                return response()->unprocessableEntity(
                    'Your artisan profile record is incomplete. Contact support before switching workspaces.'
                );
            }

            UserSetting::mergePreferences((int) $user->id, ['browse_as_customer' => false]);
            // Pure customer accounts remain customers.
            $user->user_type = UserType::User;
            $user->save();

            $this->activityLog->log($user->fresh(), 'profile.role_switched', $user, ['user_type' => UserType::User->value], $request);

            return response()->success(ApiUserFormatter::toArray($user->fresh()->load(['artisanProfile', 'kyc'])), 'Role updated.');
        }

        // Artisan shell
        UserSetting::mergePreferences((int) $user->id, ['browse_as_customer' => false]);

        if ($user->user_type === UserType::User && ! $user->artisanProfile) {
            return response()->unprocessableEntity(
                'Complete the Become an Artisan flow to add your location before switching role.'
            );
        }

        if ($user->user_type !== UserType::Artisan) {
            $user->user_type = UserType::Artisan;
            $user->save();
        }

        $this->activityLog->log($user->fresh(), 'profile.role_switched', $user, [
            'user_type' => UserType::Artisan->value,
            'browse_as_customer' => false,
        ], $request);

        return response()->success(ApiUserFormatter::toArray($user->fresh()->load(['artisanProfile', 'kyc'])), 'Role updated.');
    }

    /**
     * Customer booking publish CoC applies to plain customers and artisans browsing in customer workspace.
     */
    private function userMayUseCustomerPublishCoCPath(User $user): bool
    {
        if ($user->user_type === UserType::User) {
            return true;
        }

        if ($user->user_type === UserType::Artisan) {
            UserSetting::initializeUserDefaults((int) $user->id);
            $prefs = UserSetting::mergedPreferencesForUser((int) $user->id);

            return ($prefs['browse_as_customer'] ?? false) === true;
        }

        return false;
    }

    /** Record a marketplace Code of Conduct acknowledgement (bounded by configurable required count). */
    public function acknowledgeCodeOfConduct(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->unauthorized();
        }

        $data = $request->validate([
            'context' => ['required', 'string', 'in:publish_job,accept_job,contact_job,publish_showcase'],
        ]);

        $required = AppSetting::getInt(AppSetting::KEY_CODE_OF_CONDUCT_REQUIRED_ACCEPTANCES, 2);

        if ($data['context'] === 'publish_job') {
            if (! $this->userMayUseCustomerPublishCoCPath($user)) {
                return response()->forbidden('Switch to customer mode to publish bookings, or sign in as a customer.');
            }

            if ((int) ($user->code_of_conduct_publish_accept_count ?? 0) >= $required) {
                return response()->success(ApiUserFormatter::toArray($user->fresh()->load(['artisanProfile', 'kyc'])));
            }

            $user->forceFill([
                'code_of_conduct_publish_accept_count' => ((int) $user->code_of_conduct_publish_accept_count) + 1,
                'code_of_conduct_publish_accepted_at' => now(),
            ])->save();
        }

        if ($data['context'] === 'accept_job') {
            if ($user->user_type !== UserType::Artisan) {
                return response()->forbidden('Artisan account required.');
            }

            if ((int) ($user->code_of_conduct_artisan_accept_count ?? 0) >= $required) {
                return response()->success(ApiUserFormatter::toArray($user->fresh()->load(['artisanProfile', 'kyc'])));
            }

            $user->forceFill([
                'code_of_conduct_artisan_accept_count' => ((int) $user->code_of_conduct_artisan_accept_count) + 1,
                'code_of_conduct_artisan_accepted_at' => now(),
            ])->save();
        }

        if ($data['context'] === 'publish_showcase') {
            if ($user->user_type !== UserType::Artisan) {
                return response()->forbidden('Artisan account required.');
            }

            // Once is enough for showcase CoC — “have not accepted before”.
            if ((int) ($user->code_of_conduct_showcase_accept_count ?? 0) >= 1) {
                return response()->success(ApiUserFormatter::toArray($user->fresh()->load(['artisanProfile', 'kyc'])));
            }

            $user->forceFill([
                'code_of_conduct_showcase_accept_count' => 1,
                'code_of_conduct_showcase_accepted_at' => now(),
            ])->save();
        }

        if ($data['context'] === 'contact_job') {
            if ($this->userMayUseCustomerPublishCoCPath($user)) {
                if ((int) ($user->code_of_conduct_customer_contact_accept_count ?? 0) >= $required) {
                    return response()->success(ApiUserFormatter::toArray($user->fresh()->load(['artisanProfile', 'kyc'])));
                }

                $user->forceFill([
                    'code_of_conduct_customer_contact_accept_count' => ((int) $user->code_of_conduct_customer_contact_accept_count) + 1,
                    'code_of_conduct_customer_contact_accepted_at' => now(),
                ])->save();
            } elseif ($user->user_type === UserType::Artisan) {
                if ((int) ($user->code_of_conduct_artisan_contact_accept_count ?? 0) >= $required) {
                    return response()->success(ApiUserFormatter::toArray($user->fresh()->load(['artisanProfile', 'kyc'])));
                }

                $user->forceFill([
                    'code_of_conduct_artisan_contact_accept_count' => ((int) $user->code_of_conduct_artisan_contact_accept_count) + 1,
                    'code_of_conduct_artisan_contact_accepted_at' => now(),
                ])->save();
            } else {
                return response()->forbidden('Customer or artisan account required.');
            }
        }

        $this->activityLog->log($user, 'profile.code_of_conduct_acknowledged', $user, [
            'context' => $data['context'],
        ], $request);

        return response()->success(
            ApiUserFormatter::toArray($user->fresh()->load(['artisanProfile', 'kyc']))
        );
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->unauthorized();
        }

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', new StrongPassword],
        ]);

        $result = $this->auth->changePassword(
            $user,
            $data['current_password'],
            $data['password'],
            $data['password_confirmation'] ?? $data['password'],
        );

        /** @var User $freshUser */
        $freshUser = $result['user'];

        $this->activityLog->log($freshUser, 'profile.password_changed', $freshUser, null, $request);

        return response()->success([
            'access_token' => $result['token'],
            'token_type' => $result['token_type'],
            'token_expires_at' => $result['token_expires_at'],
            'user' => ApiUserFormatter::toArray($freshUser->load(['artisanProfile', 'kyc'])),
        ], 'Password updated. Other signed-in devices will need to sign in again.');
    }

    public function checkUsernameAvailability(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->unauthorized();
        }

        $data = $request->validate([
            'username' => ['required', 'string', 'max:30'],
        ]);

        $result = $this->usernames->checkAvailability((string) $data['username'], $user);

        return response()->success([
            'available' => $result['available'],
            'username' => $result['username'],
            'reason' => $result['reason'] ?? null,
            'can_change_username' => $this->usernames->canChangeUsername($user),
            'username_change_allowed_at' => $this->usernames->nextChangeAllowedAt($user)?->toIso8601String(),
        ]);
    }

    public function requestEmailVerification(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->unauthorized();
        }

        $this->emailVerification->send($user);

        $masked = $this->maskEmailForResponse((string) $user->email);

        return response()->success([
            'email' => $user->email,
            'masked_email' => $masked,
        ], 'Verification code sent to your email.');
    }

    public function verifyEmailOtp(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->unauthorized();
        }

        $data = $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        $this->emailVerification->verify($user, $data['code']);
        $user->forceFill(['email_verified_at' => now()])->save();

        $this->activityLog->log($user, 'profile.email_verified', $user, null, $request);

        return response()->success(
            ApiUserFormatter::toArray($user->fresh()->load(['artisanProfile', 'kyc'])),
            'Email verified.'
        );
    }

    private function maskEmailForResponse(string $email): string
    {
        $email = strtolower(trim($email));
        $parts = explode('@', $email, 2);
        if (count($parts) !== 2) {
            return '***';
        }

        $local = $parts[0];
        $domain = $parts[1];
        $visible = mb_substr($local, 0, min(2, mb_strlen($local)));

        return $visible.'***@'.$domain;
    }
}
