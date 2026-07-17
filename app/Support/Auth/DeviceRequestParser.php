<?php

declare(strict_types=1);

namespace App\Support\Auth;

use Illuminate\Http\Request;

final class DeviceRequestParser
{
    public static function fromRequest(Request $request): DeviceContext
    {
        $deviceId = $request->input('device_id');
        $deviceId = is_string($deviceId) && trim($deviceId) !== '' ? trim($deviceId) : null;

        $platform = $request->input('platform');
        $platform = is_string($platform) && trim($platform) !== '' ? trim($platform) : null;

        $deviceName = $request->input('device_name');
        $deviceName = is_string($deviceName) && trim($deviceName) !== ''
            ? mb_substr(trim($deviceName), 0, 120)
            : null;

        $appVersion = $request->input('app_version');
        $appVersion = is_string($appVersion) && trim($appVersion) !== ''
            ? mb_substr(trim($appVersion), 0, 32)
            : null;

        return new DeviceContext($deviceId, $platform, $deviceName, $appVersion);
    }
}
