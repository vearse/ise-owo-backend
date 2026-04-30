<?php

namespace App\Http\Middleware;

use App\Enums\UserType;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureArtisanProfileComplete
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || $user->user_type !== UserType::Artisan) {
            return response()->forbidden('Artisan access only.');
        }

        $profile = $user->artisanProfile;
        if (! $profile || $profile->profile_status === 'incomplete') {
            return response()->forbidden('Complete your artisan onboarding first.');
        }

        return $next($request);
    }
}
