<?php

declare(strict_types=1);

namespace Tests\Unit\VideoCdn;

use App\Services\VideoCdn\Drivers\BunnyStreamDriver;
use Tests\TestCase;

final class BunnyStreamTusSignatureTest extends TestCase
{
    public function test_tus_signature_matches_bunny_spec(): void
    {
        config([
            'video_cdn.bunny.library_id' => '12345',
            'video_cdn.bunny.api_key' => 'test-api-key',
        ]);

        $driver = new BunnyStreamDriver();
        $remoteId = '00000000-0000-0000-0000-000000000001';
        $expires = 1_700_000_000;

        $expected = hash('sha256', '12345'.'test-api-key'.$expires.$remoteId);
        $this->assertSame($expected, $driver->tusSignature($remoteId, $expires));
    }
}
