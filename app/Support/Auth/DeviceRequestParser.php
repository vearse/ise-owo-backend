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

        $platform = self::readString($request->input('platform'))
            ?? self::readString($request->input('phone_type'))
            ?? self::readString($request->header('X-Ise-Platform'))
            ?? self::readString($request->header('X-Ise-Phone-Type'))
            ?? self::readString($request->header('X-Platform'));

        $deviceName = self::readString($request->input('device_name'))
            ?? self::readString($request->header('X-Ise-Device-Name'));

        $appVersion = self::readString($request->input('app_version'))
            ?? self::readString($request->header('X-Ise-App-Version'))
            ?? self::readString($request->header('X-App-Version'));

        if ($deviceName !== null) {
            $deviceName = mb_substr($deviceName, 0, 120);
        }

        if ($appVersion !== null) {
            $appVersion = mb_substr($appVersion, 0, 32);
        }

        return new DeviceContext($deviceId, $platform, $deviceName, $appVersion);
    }

    /**
     * Client device metadata for audit logs (body fields or mobile headers).
     *
     * @return array<string, string>
     */
    public static function auditMetadataFromRequest(Request $request): array
    {
        $device = self::fromRequest($request);

        return array_filter([
            'platform' => $device->platform,
            'phone_type' => $device->platform,
            'device_name' => $device->deviceName,
            'app_version' => $device->appVersion,
        ], static fn (?string $value): bool => $value !== null && $value !== '');
    }

    private static function readString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }
}
