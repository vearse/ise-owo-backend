<?php

namespace App\Services\Identity\Dojah;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

final class DojahHttp
{
    public function client(): PendingRequest
    {
        $base = rtrim((string) config('services.dojah.base_url', 'https://api.dojah.io'), '/');
        $appId = (string) config('services.dojah.app_id', '');
        $secret = (string) config('services.dojah.secret', '');

        return Http::baseUrl($base)
            ->withHeaders([
                'AppId' => $appId,
                'Authorization' => $secret,
            ])
            ->acceptJson()
            ->timeout(45);
    }
}
