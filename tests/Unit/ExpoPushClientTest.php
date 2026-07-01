<?php

namespace Tests\Unit;

use App\Services\Notifications\ExpoPushClient;
use PHPUnit\Framework\TestCase;

class ExpoPushClientTest extends TestCase
{
    public function test_accepts_legacy_exponent_push_token_format(): void
    {
        $this->assertTrue(
            ExpoPushClient::isValidExpoPushToken('ExponentPushToken[abc123]')
        );
    }

    public function test_accepts_expo_push_token_format(): void
    {
        $this->assertTrue(
            ExpoPushClient::isValidExpoPushToken('ExpoPushToken[abc123]')
        );
    }

    public function test_rejects_invalid_push_token_format(): void
    {
        $this->assertFalse(ExpoPushClient::isValidExpoPushToken('not-a-token'));
    }
}
