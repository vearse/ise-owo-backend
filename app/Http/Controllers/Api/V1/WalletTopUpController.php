<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Payments\TopUpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class WalletTopUpController extends Controller
{
    public function __construct(
        private TopUpService $topUp,
    ) {}

    public function initialize(Request $request): JsonResponse
    {
        $minKobo = (int) config('payments.min_top_up_kobo', 50000);

        $validated = $request->validate([
            'amount_kobo' => ['required', 'integer', 'min:'.$minKobo],
            'idempotency_key' => ['required', 'string', 'max:128'],
            'callback_url' => ['nullable', 'string', 'max:512'],
        ]);

        $idempotencyKey = (string) ($request->header('Idempotency-Key') ?? $validated['idempotency_key'] ?? '');
        if ($idempotencyKey === '') {
            throw ValidationException::withMessages([
                'idempotency_key' => ['Idempotency key is required.'],
            ]);
        }

        $result = $this->topUp->initialize(
            user: $request->user(),
            amountKobo: (int) $validated['amount_kobo'],
            idempotencyKey: $idempotencyKey,
            callbackUrl: isset($validated['callback_url']) ? (string) $validated['callback_url'] : null,
        );

        return response()->success($result, 'Top-up initialized', 201);
    }

    public function status(Request $request, string $reference): JsonResponse
    {
        $result = $this->topUp->status($reference, $request->user());

        return response()->success($result);
    }

    public function verify(Request $request, string $reference): JsonResponse
    {
        $outcome = $this->topUp->verify($reference, $request->user());
        $status = $outcome['newly_credited'] ? 201 : 200;

        return response()->success($outcome['result'], 'Top-up verified', $status);
    }

    public function reconcilePending(Request $request): JsonResponse
    {
        $data = $request->validate([
            'reference' => ['nullable', 'string', 'max:64'],
        ]);

        $result = $this->topUp->reconcilePendingForUser(
            $request->user(),
            isset($data['reference']) ? (string) $data['reference'] : null,
        );

        return response()->success($result, 'Pending top-ups reconciled');
    }
}
