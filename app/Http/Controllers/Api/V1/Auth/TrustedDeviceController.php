<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\TrustedDeviceService;
use App\Services\Audit\AuditService;
use App\Support\Auth\DeviceRequestParser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TrustedDeviceController extends Controller
{
    public function __construct(
        private TrustedDeviceService $trustedDevices,
        private AuditService $audit,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return response()->unauthorized();
        }

        $currentDevice = DeviceRequestParser::fromRequest($request);
        $currentHash = $this->trustedDevices->resolveHash($currentDevice);

        $devices = $this->trustedDevices->listActiveForUser($user);
        foreach ($devices as &$device) {
            if ($currentHash !== null && isset($device['id'])) {
                $record = $user->trustedDevices()->find($device['id']);
                if ($record && $record->device_id_hash === $currentHash) {
                    $device['is_current'] = true;
                }
            }
        }
        unset($device);

        return response()->success(['devices' => $devices]);
    }

    public function destroy(Request $request, int $trustedDevice): JsonResponse
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return response()->unauthorized();
        }

        $this->trustedDevices->revokeDevice($user, $trustedDevice);

        $this->audit->logAuth(
            action: 'auth.trusted_device.revoked',
            actor: $user,
            metadata: ['trusted_device_id' => $trustedDevice],
        );

        return response()->success(null, 'Device removed.');
    }

    public function revokeOthers(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return response()->unauthorized();
        }

        $currentDevice = DeviceRequestParser::fromRequest($request);
        $currentHash = $this->trustedDevices->resolveHash($currentDevice);

        $count = $this->trustedDevices->revokeAllExcept($user, $currentHash);

        $this->audit->logAuth(
            action: 'auth.trusted_device.revoked',
            actor: $user,
            metadata: ['revoke_others' => true, 'count' => $count],
        );

        return response()->success(['revoked_count' => $count], 'Other devices signed out.');
    }
}
