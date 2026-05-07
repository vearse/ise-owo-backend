<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Media\DirectUploadConfirmationService;
use Tests\TestCase;

final class DirectUploadCloudinaryNormalizationTest extends TestCase
{
    public function test_normalize_cloud_name_plain_id_unchanged_and_does_not_throw(): void
    {
        $svc = app(DirectUploadConfirmationService::class);
        $this->assertSame('dm4c9lucg', $svc->normalizeCloudinaryCloudName('dm4c9lucg'));
    }

    public function test_normalize_cloud_name_extracts_from_res_cloudinary_url(): void
    {
        $svc = app(DirectUploadConfirmationService::class);
        $url = 'https://res.cloudinary.com/dm4c9lucg/image/upload/v171/sample.jpg';
        $this->assertSame('dm4c9lucg', $svc->normalizeCloudinaryCloudName($url));
    }

    public function test_normalize_cloud_name_extracts_from_api_v1_path(): void
    {
        $svc = app(DirectUploadConfirmationService::class);
        $url = 'https://api.cloudinary.com/v1_1/dm4c9lucg/image/upload';
        $this->assertSame('dm4c9lucg', $svc->normalizeCloudinaryCloudName($url));
    }
}
