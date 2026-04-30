<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\ApiUserFormatter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfileAvatarUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_multipart_avatar_upload_stores_relative_path_and_returns_asset_url(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $file = UploadedFile::fake()->image('face.jpg', 100, 100);

        $response = $this->post('/api/v1/profile/avatar', [
            'photo' => $file,
        ]);

        $response->assertOk();

        $fresh = $user->fresh();
        $this->assertNotNull($fresh->avatar);
        $this->assertStringStartsWith('avatars/', $fresh->avatar);
        $this->assertDoesNotMatchRegularExpression('#^https?://#i', $fresh->avatar);

        $expected = ApiUserFormatter::publicAvatarUrl($fresh->avatar);
        $response->assertJsonPath('data.avatar', $expected);

        Storage::disk('public')->assertExists($fresh->avatar);
    }
}
