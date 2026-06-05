<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\ApiUserFormatter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfileAvatarUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_multipart_avatar_upload_stores_relative_path_and_returns_asset_url(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $secureUrl = 'https://res.cloudinary.com/dm4c9lucg/image/upload/v1/ise-owo-app/profile/avatar_test.jpg';

        $response = $this->post('/api/v1/profile/avatar', [
            'public_id' => 'ise-owo-app/profile/avatar_test',
            'secure_url' => $secureUrl,
            'bytes' => 1234,
            'resource_type' => 'image',
            'format' => 'jpg',
        ]);

        $response->assertOk();

        $fresh = $user->fresh();
        $this->assertSame($secureUrl, $fresh->avatar);

        $expected = ApiUserFormatter::publicAvatarUrl($fresh->avatar);
        $response->assertJsonPath('data.avatar', $expected);
    }
}
