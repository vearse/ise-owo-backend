<?php

namespace App\Http\Controllers\Api\V1\Artisan;

use App\Http\Controllers\Controller;
use App\Services\Artisan\ArtisanCashFeeSettlementService;
use App\Services\Artisan\ArtisanCashLimitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ArtisanCashLimitController extends Controller
{
    public function __construct(
        private ArtisanCashLimitService $cashLimit,
        private ArtisanCashFeeSettlementService $settlement,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        if (! $profile) {
            abort(403, 'Artisan profile required.');
        }

        return response()->success($this->cashLimit->status($profile));
    }

    public function settle(Request $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        if (! $profile) {
            abort(403, 'Artisan profile required.');
        }

        $data = $request->validate([
            'idempotency_key' => ['nullable', 'string', 'max:128'],
        ]);

        try {
            $result = $this->settlement->settleFromWallet(
                $profile,
                $request->user(),
                $data['idempotency_key'] ?? null,
            );
        } catch (ValidationException $e) {
            throw $e;
        }

        return response()->success($result, 'Service fees paid successfully.');
    }
}
