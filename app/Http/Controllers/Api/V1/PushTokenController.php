<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Notifications\PushTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PushTokenController extends Controller
{
    public function __construct(
        private PushTokenService $tokens,
    ) {}

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:512'],
            'platform' => ['required', 'string', 'in:ios,android,web,unknown'],
            'device_id' => ['nullable', 'string', 'max:128'],
            'app_version' => ['nullable', 'string', 'max:64'],
        ]);

        $row = $this->tokens->register(
            $request->user(),
            $data['token'],
            $data['platform'],
            $data['device_id'] ?? null,
            $data['app_version'] ?? null,
        );

        return response()->success($row, 'Push token registered', 201);
    }

    public function destroy(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:512'],
        ]);

        $this->tokens->revokeByToken($request->user(), $data['token']);

        return response()->success(null, 'Push token removed');
    }
}
