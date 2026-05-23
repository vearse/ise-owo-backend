<?php

namespace Tests\Unit;

use App\Services\Sms\Sendchamp\SendchampHttpClient;
use App\Services\Sms\Sendchamp\SendchampSmsDriver;
use App\Services\Sms\SmsMessageContext;
use App\Support\Sms\SmsConfig;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SendchampSmsDriverTest extends TestCase
{
    public function test_send_message_formats_nigerian_number_without_plus(): void
    {
        Config::set('services.sendchamp.api_key', 'test-key');
        Config::set('services.sendchamp.sender_name', 'SendChamp');
        Config::set('services.sendchamp.route', 'non_dnd');

        Http::fake([
            'https://api.sendchamp.com/api/v1/sms/send' => function ($request) {
                $payload = $request->data();
                $this->assertSame(['2348012345678'], $payload['to'] ?? null);
                $this->assertSame('non_dnd', $payload['route'] ?? null);

                return Http::response([
                    'status' => 'success',
                    'code' => 200,
                    'message' => 'sent',
                ], 200);
            },
        ]);

        $driver = new SendchampSmsDriver(new SendchampHttpClient);
        $driver->sendMessage(new SmsMessageContext('+2348012345678', 'Hello'));

        Http::assertSentCount(1);
    }

    public function test_sms_config_detects_sendchamp_credentials(): void
    {
        Config::set('services.sms.default_provider', 'sendchamp');
        Config::set('services.sendchamp.api_key', 'abc');
        Config::set('services.sendchamp.sender_name', 'IseOwo');

        $this->assertTrue(SmsConfig::isConfigured());
    }
}
