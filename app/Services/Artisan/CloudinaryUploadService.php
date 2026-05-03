<?php

namespace App\Services\Artisan;

use Cloudinary\Api\Exception\ApiError;
use Cloudinary\Cloudinary;
use Cloudinary\Configuration\Configuration;
use Illuminate\Http\UploadedFile;
use RuntimeException;

class CloudinaryUploadService
{
    private function client(): Cloudinary
    {
        $cloud = config('services.cloudinary.cloud');
        $key = config('services.cloudinary.key');
        $secret = config('services.cloudinary.secret');
        if (! is_string($cloud) || $cloud === '' || ! is_string($key) || $key === '' || ! is_string($secret) || $secret === '') {
            throw new RuntimeException('Cloudinary is not configured.');
        }

        $config = new Configuration([
            'cloud' => [
                'cloud_name' => $cloud,
                'api_key' => $key,
                'api_secret' => $secret,
            ],
        ]);

        return new Cloudinary($config);
    }

    /** Server-side uploads reserved for migrations / admin tooling. Prefer client preset uploads + confirm. */
    public function destroyRemote(string $publicId, string $resourceType = 'image'): void
    {
        if ($publicId === '') {
            throw new RuntimeException('public_id missing.');
        }

        try {
            $this->client()->uploadApi()->destroy($publicId, [
                'resource_type' => $resourceType !== '' ? $resourceType : 'image',
                'invalidate' => true,
            ]);
        } catch (ApiError $e) {
            throw new RuntimeException('Cloudinary destroy failed: '.$e->getMessage(), 0, $e);
        }
    }

    /**
     * @return array{url: string, public_id: string}
     */
    public function uploadCertification(UploadedFile $file): array
    {
        $folder = (string) config('services.cloudinary.folder', 'ise-owo/certifications');
        $path = $file->getRealPath();
        if ($path === false) {
            throw new RuntimeException('Invalid upload.');
        }

        $result = $this->client()->uploadApi()->upload($path, [
            'folder' => $folder,
            'resource_type' => 'auto',
        ]);

        $url = is_array($result) ? ($result['secure_url'] ?? $result['url'] ?? null) : null;
        $publicId = is_array($result) ? ($result['public_id'] ?? null) : null;
        if (! is_string($url) || $url === '') {
            throw new RuntimeException('Cloudinary upload failed.');
        }

        return [
            'url' => $url,
            'public_id' => is_string($publicId) ? $publicId : '',
        ];
    }

    /**
     * @return array{url: string, public_id: string}
     */
    public function uploadAvatar(UploadedFile $file): array
    {
        $folder = (string) config('services.cloudinary.avatar_folder', 'ise-owo/avatars');
        $path = $file->getRealPath();
        if ($path === false) {
            throw new RuntimeException('Invalid upload.');
        }

        $result = $this->client()->uploadApi()->upload($path, [
            'folder' => $folder,
            'resource_type' => 'image',
        ]);

        $url = is_array($result) ? ($result['secure_url'] ?? $result['url'] ?? null) : null;
        $publicId = is_array($result) ? ($result['public_id'] ?? null) : null;
        if (! is_string($url) || $url === '') {
            throw new RuntimeException('Cloudinary upload failed.');
        }

        return [
            'url' => $url,
            'public_id' => is_string($publicId) ? $publicId : '',
        ];
    }
}
