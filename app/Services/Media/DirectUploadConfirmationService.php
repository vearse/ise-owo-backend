<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Enums\DirectUploadContext;
use App\Models\ArtisanService;
use App\Models\Conversation;
use App\Models\Job;
use App\Models\JobMedia;
use App\Models\Media;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\Artisan\ArtisanPortfolioAssetService;
use App\Support\ApiUserFormatter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

final class DirectUploadConfirmationService
{
    public function __construct(
        private CloudinaryDeliveryUrlVerifier $deliveryUrls,
        private CloudinaryAssetDestroyService $destroyer,
        private ArtisanPortfolioAssetService $portfolioAssets,
    ) {}

    /**
     * Resolve upload preset env name → value for GET /uploads/config.
     */
    public function presetForContext(DirectUploadContext $context): ?string
    {
        /** @phpstan-ignore nextLine */
        $config = config('cloudinary_uploads.contexts.'.$context->value);
        if (! is_array($config)) {
            return null;
        }

        $preset = isset($config['upload_preset']) && is_string($config['upload_preset']) ? trim($config['upload_preset']) : '';

        return $preset !== '' ? $preset : null;
    }

    /**
     * Which .env variable must be set when {@see presetForContext} returns null.
     */
    public function presetEnvKeyFor(DirectUploadContext $context): string
    {
        /** @var mixed $keys */
        $keys = config('cloudinary_uploads.preset_environment_keys');
        if (is_array($keys) && isset($keys[$context->value])) {
            $key = $keys[$context->value];

            return is_string($key) && $key !== '' ? $key : 'CLOUDINARY_PRESET_*';
        }

        return 'CLOUDINARY_PRESET_*';
    }

    /**
     * {@see CLOUDINARY_CLOUD_NAME} must be the short cloud id. If a full URL was pasted, extract the id.
     */
    public function normalizeCloudinaryCloudName(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }
        $s = trim($raw);
        if ($s === '') {
            return null;
        }
        if (preg_match('~res\.cloudinary\.com/([^/?#]+)~i', $s, $m) === 1) {
            return $m[1];
        }
        if (preg_match('~/v1_1/([^/?#]+)~i', $s, $m) === 1) {
            return $m[1];
        }

        return $s;
    }

    /**
     * @return array{cloud_name: string|null, upload_preset: string|null, public_id_prefix: string, upload_url_template: string, max_bytes: int, resource_types: list<string>, formats: list<string>}
     */
    public function configPayloadFor(DirectUploadContext $context): array
    {
        $cloudRaw = config('services.cloudinary.cloud');
        $cloud = $this->normalizeCloudinaryCloudName(is_string($cloudRaw) ? $cloudRaw : null);
        /** @phpstan-ignore nextLine */
        $ctx = config('cloudinary_uploads.contexts.'.$context->value);
        $preset = $this->presetForContext($context);
        /** @phpstan-ignore booleanNot.alwaysBoolean */
        if (! is_array($ctx)) {
            throw ValidationException::withMessages(['context' => ['Unknown upload context.']]);
        }

        $resourceTypes = isset($ctx['resource_types']) && is_array($ctx['resource_types']) ? array_values(array_map(strval(...), $ctx['resource_types'])) : ['image'];

        /** @phpstan-ignore offsetAccess.invalidOffset */
        return [
            'cloud_name' => $cloud,
            'upload_preset' => $preset,
            'public_id_prefix' => isset($ctx['public_id_prefix']) && is_string($ctx['public_id_prefix']) ? $ctx['public_id_prefix'] : '',
            'upload_url_template' => sprintf('https://api.cloudinary.com/v1_1/%s/{resource}/upload', $cloud ?? ''),
            'max_bytes' => isset($ctx['max_bytes']) ? (int) $ctx['max_bytes'] : 5 * 1024 * 1024,
            'resource_types' => $resourceTypes,
            'formats' => isset($ctx['formats']) && is_array($ctx['formats']) ? array_values(array_map(strval(...), $ctx['formats'])) : [],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function confirm(User $user, array $input, ?string $idempotencyKey = null): array
    {
        $cacheKey = null;

        if ($idempotencyKey !== null && trim((string) $idempotencyKey) !== '') {
            $cacheKey = 'direct_upload_confirm:'.sha1((string) $user->id.'|'.$idempotencyKey);
            /** @phpstan-ignore return.type */
            if (($cached = Cache::get($cacheKey)) !== null && is_array($cached)) {
                return $cached;
            }
        }

        $validated = $this->validatePayload($user, $input);
        $enum = DirectUploadContext::from($validated['context']);

        if ($enum === DirectUploadContext::ArtisanPortfolio
            || $enum === DirectUploadContext::ArtisanCertification
            || $enum === DirectUploadContext::ArtisanBrandPhoto) {
            $user->artisanProfile ?? $user->artisanProfile()->create(['profile_status' => 'incomplete']);
            $profile = $user->artisanProfile ?? $user->artisanProfile()->first();
            if (! $profile) {
                throw ValidationException::withMessages(['context' => ['Artisan profile is required for this upload.']]);
            }
        }

        $payload = match ($enum) {
            DirectUploadContext::ProfileAvatar => $this->finalizeProfileAvatar($user, $validated),
            DirectUploadContext::ArtisanBrandPhoto => $this->finalizeArtisanBrandPhoto($user, $validated),
            DirectUploadContext::ArtisanPortfolio => $this->finalizePortfolio($user, $validated),
            DirectUploadContext::ArtisanCertification => $this->finalizeCertification($user, $validated),
            DirectUploadContext::ArtisanServiceImage => $this->finalizeArtisanServiceImage($user, $validated),
            DirectUploadContext::KycAltId => $this->finalizeKycAltId($user, $validated),
            DirectUploadContext::KycFacePhoto => $this->finalizeKycFace($user, $validated),
            DirectUploadContext::SupportTicketAttachment => $this->finalizeSupportTicketAttachment($user, $validated),
            DirectUploadContext::JobMedia => $this->finalizeJobMedia($user, $validated),
            DirectUploadContext::ChatAttachment => $this->finalizeChatAttachment($user, $validated),
        };

        if ($cacheKey !== null) {
            Cache::put($cacheKey, $payload, now()->addDay());
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function validatePayload(User $user, array $input): array
    {
        $contextStrings = DirectUploadContext::strings();

        $data = Validator::make($input, [
            'context' => ['required', 'string', Rule::in($contextStrings)],
            'public_id' => ['required', 'string', 'max:512'],
            'secure_url' => ['required', 'url', 'max:2048'],
            'bytes' => ['required', 'integer', 'min:1'],
            'resource_type' => ['required', 'string', 'in:image,raw'],
            'format' => ['required', 'string', 'max:64'],
            'service_category_id' => ['nullable', 'integer', 'exists:service_categories,id'],
            'caption' => ['nullable', 'string', 'max:150'],
            'title' => ['sometimes', 'string', 'max:255'],
            'issuing_body' => ['nullable', 'string', 'max:255'],
            'issued_date' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date'],
            'artisan_service_id' => ['nullable', 'integer', 'exists:artisan_services,id'],
            'alt_id_type' => ['nullable', 'string', Rule::in(['bvn', 'drivers_licence', 'voters_card', 'passport'])],
            'alt_id_number' => ['nullable', 'string', 'max:50'],
            'support_ticket_uuid' => ['nullable', 'string', 'uuid'],
            'job_uuid' => ['nullable', 'string', 'uuid'],
            'conversation_uuid' => ['nullable', 'string', 'uuid'],
        ])->validate();
        $enum = DirectUploadContext::from($data['context']);

        if ($enum === DirectUploadContext::ArtisanCertification) {
            Validator::make($input, [
                'title' => ['required', 'string', 'max:255'],
            ])->validate();
        }

        if ($enum === DirectUploadContext::ArtisanServiceImage) {
            Validator::make($input, [
                'artisan_service_id' => ['required', 'integer', 'exists:artisan_services,id'],
            ])->validate();
        }

        if ($enum === DirectUploadContext::KycAltId) {
            Validator::make($input, [
                'alt_id_type' => ['required', 'string', Rule::in(['bvn', 'drivers_licence', 'voters_card', 'passport'])],
                'alt_id_number' => ['required', 'string', 'max:50'],
            ])->validate();
        }

        if ($enum === DirectUploadContext::SupportTicketAttachment) {
            Validator::make($input, [
                'support_ticket_uuid' => [
                    'required',
                    'uuid',
                    Rule::exists('support_tickets', 'uuid')->where('user_id', $user->id),
                ],
            ])->validate();
        }

        if ($enum === DirectUploadContext::JobMedia) {
            Validator::make($input, [
                'job_uuid' => ['required', 'string', 'uuid', Rule::exists('jobs', 'uuid')],
            ])->validate();
        }

        if ($enum === DirectUploadContext::ChatAttachment) {
            Validator::make($input, [
                'conversation_uuid' => [
                    'required',
                    'uuid',
                    Rule::exists('conversations', 'uuid'),
                ],
            ])->validate();
        }

        if ($enum === DirectUploadContext::ArtisanPortfolio) {
            $profile = $user->artisanProfile;
            if ($profile === null) {
                throw ValidationException::withMessages(['artisan_service_id' => ['Artisan profile required.']]);
            }
            Validator::make($input, [
                'artisan_service_id' => [
                    'required',
                    'integer',
                    Rule::exists('artisan_services', 'id')
                        ->where('artisan_profile_id', $profile->id)
                        ->whereNull('deleted_at'),
                ],
            ])->validate();
        }

        $ctxConfig = config('cloudinary_uploads.contexts.'.$enum->value);
        if (! is_array($ctxConfig)) {
            throw ValidationException::withMessages(['context' => ['Unsupported context.']]);
        }

        $cloudRaw = config('services.cloudinary.cloud');
        $cloud = $this->normalizeCloudinaryCloudName(is_string($cloudRaw) ? $cloudRaw : null);
        if ($cloud === null || $cloud === '') {
            throw ValidationException::withMessages(['cloudinary' => ['Cloudinary cloud name not configured on server.']]);
        }

        $formatLow = isset($data['format']) && is_string($data['format'])
            ? strtolower($data['format'])
            : null;

        $fmtForRules = ($formatLow === null || $formatLow === '')
            ? null
            : ($formatLow === 'jpeg' ? 'jpg' : $formatLow);

        $formats = isset($ctxConfig['formats']) && is_array($ctxConfig['formats'])
            ? array_map(static fn (string $f) => $f === 'jpeg' ? 'jpg' : $f, array_map(strtolower(...), array_map(strval(...), $ctxConfig['formats'])))
            : [];

        if ($fmtForRules !== null && $formats !== [] && ! in_array($fmtForRules, $formats, true)) {
            throw ValidationException::withMessages([
                'format' => ['This file format is not allowed for '.$enum->value.'.'],
            ]);
        }

        /** @phpstan-ignore offsetAccess.nonOffsetAccessible */
        $allowedTypes = $ctxConfig['resource_types'];
        /** @phpstan-ignore argument.type */
        if (! is_array($allowedTypes) || ! in_array($data['resource_type'], array_map(strval(...), $allowedTypes), true)) {
            throw ValidationException::withMessages([
                'resource_type' => ['Unexpected resource_type for '.$enum->value.'.'],
            ]);
        }

        $max = isset($ctxConfig['max_bytes']) ? (int) $ctxConfig['max_bytes'] : 5 * 1024 * 1024;
        if ($data['bytes'] > $max) {
            throw ValidationException::withMessages([
                'bytes' => ['File exceeds maximum size for '.$enum->value.'.'],
            ]);
        }

        /** @phpstan-ignore binaryOp.invalid (offset) */
        $prefix = isset($ctxConfig['public_id_prefix']) && is_string($ctxConfig['public_id_prefix']) ? $ctxConfig['public_id_prefix'] : '';

        /** @phpstan-ignore argument.invalidType */
        if ($prefix !== '' && ! Str::startsWith((string) $data['public_id'], $prefix.'/')) {
            throw ValidationException::withMessages([
                'public_id' => [
                    'Uploaded asset folder does not match expected prefix for '.$enum->value.'. '
                    .'Send public_id under the API public_id_prefix (mobile helper does this) or set the same folder on your unsigned Cloudinary preset.',
                ],
            ]);
        }

        try {
            $this->deliveryUrls->assertValid(
                isset($data['secure_url']) && is_string($data['secure_url']) ? $data['secure_url'] : null,
                (string) $data['public_id'],
                $cloud,
                (string) $data['resource_type'],
                $fmtForRules,
                (array) config('cloudinary_uploads.allowed_hosts', ['res.cloudinary.com']),
            );
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['secure_url' => [$e->getMessage()]]);
        }

        if (Media::query()->where('public_id', $data['public_id'])->exists()) {
            throw ValidationException::withMessages(['public_id' => ['This upload was already confirmed.']]);
        }

        $data['format_normalized'] = $fmtForRules;

        return $data;
    }

    /** @phpstan-return array<mixed> */
    private function finalizeProfileAvatar(User $user, array $validated): array
    {
        $secureUrl = (string) $validated['secure_url'];

        return DB::transaction(function () use ($user, $validated, $secureUrl): array {
            $this->removePreviousProfileMedia($user);

            $media = $this->createMediaRecord($user, DirectUploadContext::ProfileAvatar, $validated, null);

            $user->forceFill(['avatar' => $secureUrl])->save();

            return [
                'media' => $this->mediaBrief($media),
                'user' => ApiUserFormatter::toArray($user->fresh()->load(['artisanProfile', 'kyc'])),
            ];
        });
    }

    /** @phpstan-return array<mixed> */
    private function finalizeArtisanBrandPhoto(User $user, array $validated): array
    {
        $profile = $user->artisanProfile;
        abort_if(! $profile, 400, 'Artisan profile required.');

        $secureUrl = (string) $validated['secure_url'];

        return DB::transaction(function () use ($user, $profile, $validated, $secureUrl): array {
            $this->removePreviousBrandPhotoMedia($user);

            $media = $this->createMediaRecord($user, DirectUploadContext::ArtisanBrandPhoto, $validated, null);

            $profile->forceFill(['brand_photo_url' => $secureUrl])->save();

            $fresh = $profile->fresh();

            return [
                'media' => $this->mediaBrief($media),
                'artisan_profile' => [
                    'id' => $fresh?->id,
                    'brand_photo_url' => $fresh?->brandPhotoPublicUrl(),
                    'avatar_display_preference' => $fresh?->resolvedAvatarDisplayPreference() ?? 'live',
                    'display_avatar' => $fresh?->displayAvatarUrl(),
                ],
                'user' => ApiUserFormatter::toArray($user->fresh()->load(['artisanProfile', 'kyc'])),
            ];
        });
    }

    /** @phpstan-return array<mixed> */
    private function finalizePortfolio(User $user, array $validated): array
    {
        /** @phpstan-ignore booleanNot.alwaysBoolean */
        $profile = $user->artisanProfile;
        abort_if(! $profile, 400, 'Artisan profile required.');

        $secureUrl = (string) $validated['secure_url'];
        /** @phpstan-ignore cast.int */
        $artisanServiceId = (int) $validated['artisan_service_id'];
        $caption = isset($validated['caption']) && is_string($validated['caption']) ? $validated['caption'] : null;

        return DB::transaction(function () use ($profile, $user, $validated, $secureUrl, $artisanServiceId, $caption): array {
            $photo = $this->portfolioAssets->addPhoto($profile, $secureUrl, $artisanServiceId, $caption);
            $media = $this->createMediaRecord($user, DirectUploadContext::ArtisanPortfolio, $validated, $photo);

            return [
                'media' => $this->mediaBrief($media),
                'portfolio_photo' => $photo->fresh(['serviceCategory', 'artisanService.service']),
            ];
        });
    }

    /** @phpstan-return array<mixed> */
    private function finalizeCertification(User $user, array $validated): array
    {
        $profile = $user->artisanProfile;
        abort_if(! $profile, 400, 'Artisan profile required.');

        $secureUrl = (string) $validated['secure_url'];
        /** @phpstan-ignore cast.string */
        $fmt = $validated['format_normalized'] ?? '';
        /** @phpstan-ignore cast.int */
        $fileType = $fmt === 'pdf' ? 'pdf' : 'png';

        /** @phpstan-ignore cast.string */
        $title = isset($validated['title']) && is_string($validated['title']) ? $validated['title'] : '';
        /** @phpstan-ignore cast.int */
        $serviceCategoryId = isset($validated['service_category_id']) ? (int) $validated['service_category_id'] : null;
        /** @phpstan-ignore cast.string */
        $issuingBody = isset($validated['issuing_body']) && is_string($validated['issuing_body']) ? $validated['issuing_body'] : null;
        /** @phpstan-ignore cast.string */
        $issuedDate = isset($validated['issued_date']) ? $validated['issued_date'] : null;
        /** @phpstan-ignore cast.string */
        $expiryDate = isset($validated['expiry_date']) ? $validated['expiry_date'] : null;

        return DB::transaction(function () use ($profile, $user, $validated, $secureUrl, $fileType, $title, $serviceCategoryId, $issuingBody, $issuedDate, $expiryDate): array {
            $cert = $this->portfolioAssets->addCertification($profile, $secureUrl, $fileType, [
                'title' => $title,
                'service_category_id' => $serviceCategoryId ?: null,
                'issuing_body' => $issuingBody ?? null,
                'issued_date' => $issuedDate ?? null,
                'expiry_date' => $expiryDate ?? null,
            ]);
            $cert->forceFill([
                'verification_status' => 'unverified',
                'is_visible' => false,
            ])->save();
            $cert->files()->create([
                'file_url' => $secureUrl,
                'file_type' => $fileType,
                'sort_order' => 0,
            ]);

            $media = $this->createMediaRecord($user, DirectUploadContext::ArtisanCertification, $validated, $cert);

            return [
                'media' => $this->mediaBrief($media),
                'certification' => $cert->fresh(['serviceCategory', 'files']),
            ];
        });
    }

    /** @phpstan-return array<mixed> */
    private function finalizeArtisanServiceImage(User $user, array $validated): array
    {
        /** @phpstan-ignore argument.type */
        $serviceId = (int) $validated['artisan_service_id'];

        /** @phpstan-ignore argument.type */
        $service = ArtisanService::query()
            ->with('artisanProfile')
            ->whereKey($serviceId)
            ->whereRelation('artisanProfile', 'user_id', '=', $user->id)
            ->firstOrFail();

        $secureUrl = (string) $validated['secure_url'];

        return DB::transaction(function () use ($user, $service, $validated, $secureUrl): array {
            $previous = Media::query()
                ->where('subject_type', ArtisanService::class)
                ->where('subject_id', $service->getKey())
                ->get();

            foreach ($previous as $row) {
                $this->destroyer->destroyMediaRecord($row);
            }

            $service->forceFill(['image_url' => $secureUrl])->save();

            $media = $this->createMediaRecord($user, DirectUploadContext::ArtisanServiceImage, $validated, $service);

            return [
                'media' => $this->mediaBrief($media),
                'artisan_service' => $service->fresh(['service', 'serviceCategory']),
            ];
        });
    }

    /** @phpstan-return array<mixed> */
    private function finalizeKycAltId(User $user, array $validated): array
    {
        $secureUrl = (string) $validated['secure_url'];
        $kyc = $user->kyc ?? $user->kyc()->create([]);

        return DB::transaction(function () use ($user, $kyc, $validated, $secureUrl): array {
            $this->purgeLegacyMediaContexts($user, DirectUploadContext::KycAltId);

            $kyc->forceFill([
                'alt_id_type' => isset($validated['alt_id_type']) ? (string) $validated['alt_id_type'] : null,
                'alt_id_number' => isset($validated['alt_id_number']) ? (string) $validated['alt_id_number'] : null,
                'alt_id_photo' => $secureUrl,
                'alt_id_verified' => false,
            ])->save();

            $media = $this->createMediaRecord($user, DirectUploadContext::KycAltId, $validated, null);

            return [
                'media' => $this->mediaBrief($media),
                'kyc' => $kyc->fresh()->only(['alt_id_type', 'alt_id_number', 'alt_id_photo', 'alt_id_verified']),
            ];
        });
    }

    /** @phpstan-return array<mixed> */
    private function finalizeKycFace(User $user, array $validated): array
    {
        $secureUrl = (string) $validated['secure_url'];
        $kyc = $user->kyc ?? $user->kyc()->create([]);

        return DB::transaction(function () use ($user, $kyc, $validated, $secureUrl): array {
            $this->purgeLegacyMediaContexts($user, DirectUploadContext::KycFacePhoto);

            $kyc->forceFill([
                'face_photo' => $secureUrl,
                'face_verified' => false,
            ])->save();

            $media = $this->createMediaRecord($user, DirectUploadContext::KycFacePhoto, $validated, null);

            return [
                'media' => $this->mediaBrief($media),
                'face_photo' => $kyc->fresh()->face_photo,
            ];
        });
    }

    /** @phpstan-return array<mixed> */
    private function finalizeSupportTicketAttachment(User $user, array $validated): array
    {
        /** @phpstan-ignore cast.string */
        $ticketUuid = (string) $validated['support_ticket_uuid'];
        $ticket = SupportTicket::query()
            ->where('uuid', $ticketUuid)
            ->where('user_id', $user->id)
            ->firstOrFail();

        return DB::transaction(function () use ($user, $validated, $ticket): array {
            $media = $this->createMediaRecord($user, DirectUploadContext::SupportTicketAttachment, $validated, $ticket);

            return [
                'media' => $this->mediaBrief($media),
                'support_ticket_uuid' => $ticket->uuid,
                'attachments' => $ticket->attachments()->orderBy('id')->get()->map(fn (Media $m) => $this->mediaBrief($m))->values()->all(),
            ];
        });
    }

    /** @phpstan-return array<mixed> */
    private function finalizeJobMedia(User $user, array $validated): array
    {
        /** @phpstan-ignore cast.string */
        $jobUuid = (string) $validated['job_uuid'];
        $job = Job::query()->where('uuid', $jobUuid)->firstOrFail();

        Gate::forUser($user)->authorize('manageMedia', $job);

        if ($job->media()->count() >= 4) {
            throw ValidationException::withMessages([
                'job_uuid' => ['Maximum of 4 images allowed.'],
            ]);
        }

        $secureUrl = (string) $validated['secure_url'];
        /** @phpstan-ignore cast.string */
        $fmt = isset($validated['format_normalized']) && is_string($validated['format_normalized'])
            ? $validated['format_normalized']
            : 'jpg';
        $mime = match ($fmt) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };

        return DB::transaction(function () use ($user, $validated, $job, $secureUrl, $mime): array {
            $sort = (int) $job->media()->max('sort_order') + 1;

            $jobMedia = JobMedia::query()->create([
                'job_id' => $job->id,
                'disk' => 'cloudinary',
                'path' => $secureUrl,
                'mime' => $mime,
                'size' => (int) $validated['bytes'],
                'sort_order' => $sort,
            ]);

            $media = $this->createMediaRecord($user, DirectUploadContext::JobMedia, $validated, $jobMedia);

            return [
                'job_media' => [
                    'id' => $jobMedia->id,
                    'url' => $jobMedia->url(),
                ],
                'media' => $this->mediaBrief($media),
            ];
        });
    }

    /** @phpstan-return array<mixed> */
    private function finalizeChatAttachment(User $user, array $validated): array
    {
        /** @phpstan-ignore cast.string */
        $conversationUuid = (string) $validated['conversation_uuid'];
        $conversation = Conversation::query()
            ->where('uuid', $conversationUuid)
            ->with('job')
            ->firstOrFail();

        Gate::forUser($user)->authorize('send', $conversation);

        $secureUrl = (string) $validated['secure_url'];

        return DB::transaction(function () use ($user, $validated, $conversation, $secureUrl): array {
            $media = $this->createMediaRecord($user, DirectUploadContext::ChatAttachment, $validated, $conversation);

            return [
                'secure_url' => $secureUrl,
                'conversation_uuid' => $conversation->uuid,
                'media' => $this->mediaBrief($media),
            ];
        });
    }

    private function createMediaRecord(
        User $user,
        DirectUploadContext $context,
        array $validated,
        ?Model $subject,
    ): Media {
        $payload = [
            'uploaded_by' => $user->id,
            'context' => $context->value,
            'public_id' => (string) $validated['public_id'],
            'secure_url' => (string) $validated['secure_url'],
            'resource_type' => (string) $validated['resource_type'],
            'format' => isset($validated['format_normalized']) && is_string($validated['format_normalized']) ? $validated['format_normalized'] : null,
            'bytes' => (int) $validated['bytes'],
        ];

        if ($subject instanceof Model) {
            $payload['subject_type'] = $subject::class;
            $payload['subject_id'] = $subject->getKey();
        }

        /** @phpstan-ignore return.type */
        return Media::query()->create($payload);
    }

    /** @phpstan-return array<mixed> */
    private function mediaBrief(Media $media): array
    {
        return [
            'uuid' => $media->uuid,
            'context' => $media->context,
            'public_id' => $media->public_id,
            'secure_url' => $media->secure_url,
        ];
    }

    private function purgeLegacyMediaContexts(User $user, DirectUploadContext $context): void
    {
        $rows = Media::query()
            ->where('uploaded_by', $user->id)
            ->where('context', $context->value)
            ->get();

        foreach ($rows as $row) {
            $this->destroyer->destroyMediaRecord($row);
        }
    }

    private function removePreviousProfileMedia(User $user): void
    {
        $rows = Media::query()
            ->where('uploaded_by', $user->id)
            ->where('context', DirectUploadContext::ProfileAvatar->value)
            ->get();

        foreach ($rows as $row) {
            $this->destroyer->destroyMediaRecord($row);
        }
    }

    private function removePreviousBrandPhotoMedia(User $user): void
    {
        $rows = Media::query()
            ->where('uploaded_by', $user->id)
            ->where('context', DirectUploadContext::ArtisanBrandPhoto->value)
            ->get();

        foreach ($rows as $row) {
            $this->destroyer->destroyMediaRecord($row);
        }
    }
}
