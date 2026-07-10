<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Payments\TopUpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WalletTopUpController extends Controller
{
    public function __construct(
        private TopUpService $topUp,
    ) {}

    public function initialize(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'amount_kobo' => ['required', 'integer', 'min:100'],
        ]);

        $idempotencyKey = (string) ($request->header('Idempotency-Key') ?? $request->input('idempotency_key') ?? '');
        if ($idempotencyKey === '') {
            $idempotencyKey = 'init:'.md5($request->user()->id.'|'.$validated['amount_kobo'].'|'.now()->timestamp);
        }

        $result = $this->topUp->initialize(
            user: $request->user(),
            amountKobo: (int) $validated['amount_kobo'],
            idempotencyKey: $idempotencyKey,
        );

        return response()->success($result, 'Top-up initialized', 201);
    }

    public function status(Request $request, string $reference): JsonResponse
    {
        $result = $this->topUp->status($reference, $request->user());

        return response()->success($result);
    }
}
