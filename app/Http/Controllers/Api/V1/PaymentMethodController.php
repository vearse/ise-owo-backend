<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Payments\CustomerPaymentMethodService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PaymentMethodController extends Controller
{
    public function __construct(
        private CustomerPaymentMethodService $paymentMethods,
    ) {}

    public function index(Request $request): JsonResponse
    {
        return response()->success([
            'payment_methods' => $this->paymentMethods->listForUser($request->user()),
        ]);
    }

    public function initialize(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'idempotency_key' => ['required', 'string', 'max:128'],
            'callback_url' => ['nullable', 'string', 'max:512'],
        ]);

        $idempotencyKey = (string) ($request->header('Idempotency-Key') ?? $validated['idempotency_key'] ?? '');
        if ($idempotencyKey === '') {
            throw ValidationException::withMessages([
                'idempotency_key' => ['Idempotency key is required.'],
            ]);
        }

        $result = $this->paymentMethods->initializeSaveCard(
            user: $request->user(),
            idempotencyKey: $idempotencyKey,
            callbackUrl: isset($validated['callback_url']) ? (string) $validated['callback_url'] : null,
        );

        return response()->success($result, 'Card checkout initialized', 201);
    }

    public function verify(Request $request, string $reference): JsonResponse
    {
        $outcome = $this->paymentMethods->verifySaveCard($reference, $request->user());
        $status = $outcome['newly_saved'] ? 201 : 200;

        return response()->success([
            ...$outcome['result'],
            'payment_method' => $outcome['payment_method'],
            'newly_saved' => $outcome['newly_saved'],
        ], 'Card verified', $status);
    }

    public function destroy(Request $request, string $uuid): JsonResponse
    {
        $this->paymentMethods->deactivate($request->user(), $uuid);

        return response()->success(null, 'Card removed');
    }
}
