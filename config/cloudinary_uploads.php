<?php

declare(strict_types=1);

/** @var array<int, mixed> */
$decodedHosts = (array) json_decode((string) env('CLOUDINARY_ALLOWED_HOST_JSON', '[]'), true);

$hosts = ['res.cloudinary.com'];
foreach ($decodedHosts as $h) {
    if (is_string($h) && $h !== '') {
        $hosts[] = strtolower($h);
    }
}

$hosts = array_values(array_unique($hosts));

$folder = trim((string) env('CLOUDINARY_FOLDER', 'ise-owo-app'));
$folder = $folder !== '' ? $folder : 'ise-owo-app';

$segments = [
    'profile_avatar' => 'profile',
    'artisan_brand_photo' => 'profile',
    'artisan_portfolio' => 'portfolio',
    'artisan_certification' => 'certifications',
    'artisan_service_image' => 'services',
    'kyc_alt_id' => 'kyc-alt',
    'kyc_face_photo' => 'kyc-face',
    'support_ticket_attachment' => 'support',
    'job_media' => 'jobs',
    'chat_attachment' => 'chat',
];

/** @var callable(string): array{public_id_prefix: string, folder_segment: string} */
$prefixFor = static fn (string $seg): array => [
    /** Full prefix without trailing slash */
    'public_id_prefix' => $folder.'/'.$seg,
    'folder_segment' => $seg,
];

return [

    'base_folder' => $folder,

    'allowed_hosts' => $hosts,

    /** Env var that must hold the preset name — returned in 503 from GET /uploads/config when unset */
    'preset_environment_keys' => [
        'profile_avatar' => 'CLOUDINARY_PRESET_PROFILE',
        'artisan_brand_photo' => 'CLOUDINARY_PRESET_PROFILE',
        'artisan_portfolio' => 'CLOUDINARY_PRESET_PORTFOLIO',
        'artisan_certification' => 'CLOUDINARY_PRESET_CERTIFICATION',
        'artisan_service_image' => 'CLOUDINARY_PRESET_ARTISAN_SERVICE',
        'kyc_alt_id' => 'CLOUDINARY_PRESET_KYC_ALT_ID',
        'kyc_face_photo' => 'CLOUDINARY_PRESET_KYC_FACE',
        'support_ticket_attachment' => 'CLOUDINARY_PRESET_SUPPORT',
        'job_media' => 'CLOUDINARY_PRESET_JOB_MEDIA',
        'chat_attachment' => 'CLOUDINARY_PRESET_CHAT',
    ],

    'contexts' => [
        'profile_avatar' => array_merge([
            'upload_preset' => env('CLOUDINARY_PRESET_PROFILE'),
            'max_bytes' => 4 * 1024 * 1024,
            'resource_types' => ['image'],
            'formats' => ['jpg', 'jpeg', 'png', 'webp'],
        ], $prefixFor($segments['profile_avatar'])),
        'artisan_brand_photo' => array_merge([
            'upload_preset' => env('CLOUDINARY_PRESET_PROFILE'),
            'max_bytes' => 4 * 1024 * 1024,
            'resource_types' => ['image'],
            'formats' => ['jpg', 'jpeg', 'png', 'webp'],
        ], $prefixFor($segments['artisan_brand_photo'])),
        'artisan_portfolio' => array_merge([
            'upload_preset' => env('CLOUDINARY_PRESET_PORTFOLIO'),
            'max_bytes' => 4 * 1024 * 1024,
            'resource_types' => ['image'],
            'formats' => ['jpg', 'jpeg', 'png', 'webp'],
        ], $prefixFor($segments['artisan_portfolio'])),
        'artisan_certification' => array_merge([
            'upload_preset' => env('CLOUDINARY_PRESET_CERTIFICATION'),
            'max_bytes' => 4 * 1024 * 1024,
            'resource_types' => ['image', 'raw'],
            'formats' => ['jpg', 'jpeg', 'png', 'webp', 'pdf'],
        ], $prefixFor($segments['artisan_certification'])),
        'artisan_service_image' => array_merge([
            'upload_preset' => env('CLOUDINARY_PRESET_ARTISAN_SERVICE'),
            'max_bytes' => 4 * 1024 * 1024,
            'resource_types' => ['image'],
            'formats' => ['jpg', 'jpeg', 'png', 'webp'],
            'needs_artisan_service_id' => true,
        ], $prefixFor($segments['artisan_service_image'])),
        'kyc_alt_id' => array_merge([
            'upload_preset' => env('CLOUDINARY_PRESET_KYC_ALT_ID'),
            'max_bytes' => 4 * 1024 * 1024,
            'resource_types' => ['image', 'raw'],
            'formats' => ['jpg', 'jpeg', 'png', 'webp', 'pdf'],
        ], $prefixFor($segments['kyc_alt_id'])),
        'kyc_face_photo' => array_merge([
            'upload_preset' => env('CLOUDINARY_PRESET_KYC_FACE'),
            'max_bytes' => 4 * 1024 * 1024,
            'resource_types' => ['image'],
            'formats' => ['jpg', 'jpeg', 'png', 'webp'],
        ], $prefixFor($segments['kyc_face_photo'])),
        'support_ticket_attachment' => array_merge([
            'upload_preset' => env('CLOUDINARY_PRESET_SUPPORT'),
            'max_bytes' => 4 * 1024 * 1024,
            'resource_types' => ['image', 'raw'],
            'formats' => ['jpg', 'jpeg', 'png', 'webp', 'pdf'],
        ], $prefixFor($segments['support_ticket_attachment'])),
        'job_media' => array_merge([
            'upload_preset' => env('CLOUDINARY_PRESET_JOB_MEDIA', env('CLOUDINARY_PRESET_PORTFOLIO')),
            'max_bytes' => 5 * 1024 * 1024,
            'resource_types' => ['image'],
            'formats' => ['jpg', 'jpeg', 'png', 'webp'],
        ], $prefixFor($segments['job_media'])),
        'chat_attachment' => array_merge([
            'upload_preset' => env('CLOUDINARY_PRESET_CHAT', env('CLOUDINARY_PRESET_JOB_MEDIA', env('CLOUDINARY_PRESET_PORTFOLIO'))),
            'max_bytes' => 5 * 1024 * 1024,
            'resource_types' => ['image'],
            'formats' => ['jpg', 'jpeg', 'png', 'webp'],
        ], $prefixFor($segments['chat_attachment'])),
    ],

    /** Rows with no subject attachment older than N hours — candidate for pruning */
    'abandoned_hours' => (int) env('MEDIA_ABANDONED_AFTER_HOURS', 168),

];
