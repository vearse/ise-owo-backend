<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the current user from a Bearer token when present, without requiring auth.
 * Used for public customer routes that still need to know "who is browsing" (e.g. hide self from artisan listings).
 */
class OptionalSanctumAuthentication
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('sanctum')->user();

        if ($user !== null) {
            $request->setUserResolver(static fn () => $user);
        }

        return $next($request);
    }
}
