<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

class RequirePinForMoney
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            abort(401);
        }

        if (! $user->pin_hash) {
            return response()->json([
                'success' => false,
                'message' => 'Set a PIN before performing wallet actions.',
                'errors' => ['pin' => ['pin_required']],
            ], 422);
        }

        if ($user->require_pin_for_sensitive_actions) {
            $pin = (string) ($request->header('X-Pin') ?? $request->input('pin') ?? '');
            if ($pin === '' || ! Hash::check($pin, (string) $user->pin_hash)) {
                return response()->json([
                    'success' => false,
                    'message' => 'PIN verification required.',
                    'errors' => ['pin' => ['pin_verification_required']],
                ], 403);
            }
        }

        return $next($request);
    }
}
