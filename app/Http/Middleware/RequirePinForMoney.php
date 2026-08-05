<?php

namespace App\Http\Middleware;

use App\Services\Auth\CredentialAttemptService;
use Closure;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

class RequirePinForMoney
{
    public function __construct(
        private CredentialAttemptService $credentialAttempts,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            abort(401);
        }

        // Cash job capture does not debit the wallet — skip PIN for cash only.
        if ($this->isCashPaymentMethod($request)) {
            return $next($request);
        }

        if (! $user->pin_hash) {
            return response()->json([
                'success' => false,
                'message' => 'Set a PIN before performing wallet actions.',
                'errors' => ['pin' => ['pin_required']],
            ], 422);
        }

        if ($user->require_pin_for_sensitive_actions) {
            try {
                $this->credentialAttempts->assertPinNotLocked($user);
            } catch (HttpResponseException $e) {
                return $e->getResponse();
            }

            $pin = (string) ($request->header('X-Pin') ?? $request->input('pin') ?? '');
            $pin = preg_replace('/\D/', '', $pin) ?? '';
            if ($pin === '' || ! Hash::check($pin, (string) $user->pin_hash)) {
                try {
                    $this->credentialAttempts->recordPinFailure($user);
                } catch (HttpResponseException $e) {
                    return $e->getResponse();
                }
            }

            $this->credentialAttempts->clearPinFailures($user);
        }

        return $next($request);
    }

    private function isCashPaymentMethod(Request $request): bool
    {
        $method = strtolower(trim((string) $request->input('payment_method', '')));

        return $method === 'cash';
    }
}
