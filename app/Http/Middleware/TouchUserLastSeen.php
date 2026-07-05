<?php

namespace App\Http\Middleware;

use App\Services\Engagement\ReEngagementService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class TouchUserLastSeen
{
    public function __construct(
        private ReEngagementService $reEngagement,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && Cache::add('touch_last_seen:'.$user->id, 1, now()->addMinutes(15))) {
            $this->reEngagement->recordActivity($user);
        }

        return $next($request);
    }
}
