<?php

declare(strict_types=1);

namespace App\Services\Artisan;

use App\Enums\DirectUploadContext;
use App\Models\ArtisanCertification;
use App\Models\ArtisanProfile;
use App\Models\Media;
use App\Models\User;
use App\Services\Media\CloudinaryDeliveryUrlVerifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Validates Cloudinary uploads and persists artisan certification batches.
 */
final class ArtisanCertificationBatchService
{
    public function __construct(
        private ArtisanPortfolioAssetService $assets,
        private CloudinaryDeliveryUrlVerifier $deliveryUrls,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public function store(User $user, array $input): ArtisanCertification
    {
        $profile = $user->artisanProfile;
        if (! $profile instanceof ArtisanProfile) {
            $user->artisanProfile()->create(['profile_status' => 'incomplete']);
            $profile = $user->artisanProfile()->first();
        }
        abort_if(! $profile instanceof ArtisanProfile, 400, 'Artisan profile required.');

        $data = Validator::make($input, [
            'artisan_service_id' => ['required', 'integer', 'exists:artisan_services,id'],
            'title' => ['required', 'string', 'min:5', 'max:255'],
            'issuing_body' => ['required', 'string', 'min:5', 'max:255'],
            'issued_date' => ['required', 'date'],
            'files' => ['required', 'array', 'min:'.ArtisanPortfolioAssetService::MIN_CERTIFICATION_FILES, 'max:'.ArtisanPortfolioAssetService::MAX_CERTIFICATION_FILES],
            'files.*.public_id' => ['required', 'string', 'max:512'],
            'files.*.secure_url' => ['required', 'url', 'max:2048'],
            'files.*.bytes' => ['required', 'integer', 'min:1'],
            'files.*.resource_type' => ['required', 'string', 'in:image,raw'],
            'files.*.format' => ['required', 'string', 'max:64'],
        ])->validate();

        $serviceOwned = $profile->services()->whereKey((int) $data['artisan_service_id'])->exists();
        if (! $serviceOwned) {
            throw ValidationException::withMessages([
                'artisan_service_id' => ['Select one of your own services.'],
            ]);
        }

        $normalizedFiles = [];
        foreach ($data['files'] as $index => $fileInput) {
            if (! is_array($fileInput)) {
                throw ValidationException::withMessages(['files' => ['Invalid file payload.']]);
            }
            $validated = $this->validateFilePayload($fileInput);
            $normalizedFiles[] = [
                'file_url' => (string) $validated['secure_url'],
                'file_type' => $validated['file_type'],
                'validated' => $validated,
            ];
        }

        return DB::transaction(function () use ($profile, $user, $data, $normalizedFiles): ArtisanCertification {
            $cert = $this->assets->createCertificationBatch($profile, [
                'title' => (string) $data['title'],
                'issuing_body' => (string) $data['issuing_body'],
                'artisan_service_id' => (int) $data['artisan_service_id'],
                'issued_date' => (string) $data['issued_date'],
            ], array_map(static fn (array $f): array => [
                'file_url' => $f['file_url'],
                'file_type' => $f['file_type'],
            ], $normalizedFiles));

            foreach ($normalizedFiles as $file) {
                $this->createMediaRecord($user, $file['validated'], $cert);
            }

            return $cert->fresh(['serviceCategory', 'artisanService.service', 'files']);
        });
    }

    /**
     * @param  array<string, mixed>  $fileInput
     * @return array<string, mixed>
     */
    private function validateFilePayload(array $fileInput): array
    {
        $ctxConfig = config('cloudinary_uploads.contexts.'.DirectUploadContext::ArtisanCertification->value);
        if (! is_array($ctxConfig)) {
            throw ValidationException::withMessages(['files' => ['Certification upload context is not configured.']]);
        }

        $cloudRaw = config('services.cloudinary.cloud');
        $cloud = $this->normalizeCloudName(is_string($cloudRaw) ? $cloudRaw : null);
        if ($cloud === null || $cloud === '') {
            throw ValidationException::withMessages(['cloudinary' => ['Cloudinary cloud name not configured on server.']]);
        }

        $formatLow = isset($fileInput['format']) && is_string($fileInput['format'])
            ? strtolower($fileInput['format'])
            : null;
        $fmtForRules = ($formatLow === null || $formatLow === '')
            ? null
            : ($formatLow === 'jpeg' ? 'jpg' : $formatLow);

        $formats = isset($ctxConfig['formats']) && is_array($ctxConfig['formats'])
            ? array_map(static fn (string $f) => $f === 'jpeg' ? 'jpg' : $f, array_map(strtolower(...), array_map(strval(...), $ctxConfig['formats'])))
            : [];

        if ($fmtForRules !== null && $formats !== [] && ! in_array($fmtForRules, $formats, true)) {
            throw ValidationException::withMessages(['format' => ['This file format is not allowed for certifications.']]);
        }

        $allowedTypes = $ctxConfig['resource_types'] ?? [];
        if (! is_array($allowedTypes) || ! in_array((string) $fileInput['resource_type'], array_map(strval(...), $allowedTypes), true)) {
            throw ValidationException::withMessages(['resource_type' => ['Unexpected resource_type for certification.']]);
        }

        $max = isset($ctxConfig['max_bytes']) ? (int) $ctxConfig['max_bytes'] : 4 * 1024 * 1024;
        if ((int) $fileInput['bytes'] > $max) {
            throw ValidationException::withMessages(['bytes' => ['File exceeds maximum size for certifications.']]);
        }

        $prefix = isset($ctxConfig['public_id_prefix']) && is_string($ctxConfig['public_id_prefix']) ? $ctxConfig['public_id_prefix'] : '';
        if ($prefix !== '' && ! Str::startsWith((string) $fileInput['public_id'], $prefix.'/')) {
            throw ValidationException::withMessages(['public_id' => ['Uploaded asset folder does not match expected prefix.']]);
        }

        try {
            $this->deliveryUrls->assertValid(
                isset($fileInput['secure_url']) && is_string($fileInput['secure_url']) ? $fileInput['secure_url'] : null,
                (string) $fileInput['public_id'],
                $cloud,
                (string) $fileInput['resource_type'],
                $fmtForRules,
                (array) config('cloudinary_uploads.allowed_hosts', ['res.cloudinary.com']),
            );
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['secure_url' => [$e->getMessage()]]);
        }

        if (Media::query()->where('public_id', $fileInput['public_id'])->exists()) {
            throw ValidationException::withMessages(['public_id' => ['This upload was already confirmed.']]);
        }

        $fileType = $fmtForRules === 'pdf' ? 'pdf' : 'png';

        return [
            'public_id' => (string) $fileInput['public_id'],
            'secure_url' => (string) $fileInput['secure_url'],
            'bytes' => (int) $fileInput['bytes'],
            'resource_type' => (string) $fileInput['resource_type'],
            'format' => (string) $fileInput['format'],
            'format_normalized' => $fmtForRules,
            'file_type' => $fileType,
        ];
    }

    private function normalizeCloudName(?string $raw): ?string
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

        return $s;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function createMediaRecord(User $user, array $validated, ArtisanCertification $cert): Media
    {
        return Media::query()->create([
            'uploaded_by' => $user->id,
            'context' => DirectUploadContext::ArtisanCertification->value,
            'public_id' => (string) $validated['public_id'],
            'secure_url' => (string) $validated['secure_url'],
            'bytes' => (int) $validated['bytes'],
            'resource_type' => (string) $validated['resource_type'],
            'format' => isset($validated['format_normalized']) && is_string($validated['format_normalized'])
                ? $validated['format_normalized']
                : (string) $validated['format'],
            'subject_type' => ArtisanCertification::class,
            'subject_id' => $cert->id,
        ]);
    }
}
