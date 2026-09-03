<?php

declare(strict_types=1);

namespace Tests\Unit\VideoCdn;

use App\Services\VideoCdn\Drivers\BunnyStreamDriver;
use Tests\TestCase;

final class BunnyStreamPlaybackUrlsTest extends TestCase
{
    public function test_playback_urls_include_hls_mp4_and_embed_player(): void
    {
        config([
            'video_cdn.bunny.library_id' => '722912',
            'video_cdn.bunny.api_key' => 'test-key',
            'video_cdn.bunny.cdn_hostname' => 'vz-test.b-cdn.net',
        ]);

        $driver = new BunnyStreamDriver();
        $videoId = '31688b09-2f50-4f47-bc88-5e762a7c8379';
        $urls = $driver->playbackUrls($videoId);

        $this->assertSame(
            'https://vz-test.b-cdn.net/'.$videoId.'/playlist.m3u8',
            $urls['playback_url'],
        );
        $this->assertStringContainsString('/play_360p.mp4', (string) $urls['mp4_url']);
        $this->assertSame(
            'https://player.mediadelivery.net/play/722912/'.$videoId,
            $urls['embed_url'],
        );
    }

    public function test_playback_urls_are_signed_when_cdn_token_key_set(): void
    {
        config([
            'video_cdn.bunny.library_id' => '722912',
            'video_cdn.bunny.api_key' => 'test-key',
            'video_cdn.bunny.cdn_hostname' => 'vz-test.b-cdn.net',
            'video_cdn.bunny.cdn_token_key' => 'token-secret',
            'video_cdn.bunny.cdn_token_ttl_seconds' => 3600,
        ]);

        $videoId = '31688b09-2f50-4f47-bc88-5e762a7c8379';
        $urls = (new BunnyStreamDriver())->playbackUrls($videoId, ['mp4_file' => 'play_360p.mp4']);

        $this->assertStringContainsString('token=', (string) $urls['mp4_url']);
        $this->assertStringContainsString('expires=', (string) $urls['mp4_url']);
        $this->assertStringContainsString('play_360p.mp4', (string) $urls['mp4_url']);
        $this->assertStringContainsString('token=', (string) $urls['playback_url']);
    }

    public function test_mp4_file_picks_highest_available_resolution(): void
    {
        config([
            'video_cdn.bunny.library_id' => '722912',
            'video_cdn.bunny.cdn_hostname' => 'vz-test.b-cdn.net',
        ]);

        $videoId = '31688b09-2f50-4f47-bc88-5e762a7c8379';
        $urls = (new BunnyStreamDriver())->playbackUrls($videoId, [
            'available_resolutions' => '240p,360p',
        ]);

        $this->assertStringContainsString('/play_360p.mp4', (string) $urls['mp4_url']);
    }
}
