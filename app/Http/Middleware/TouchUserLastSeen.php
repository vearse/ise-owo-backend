<?php

namespace App\Http\Middleware;

use App\Services\Engagement\ReEngagementService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class TouchUserLastSeen
{
    public function __construct(
        private ReEngagementService $reEngagement,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && Cache::add('touch_last_seen:'.$user->id, 1, now()->addMinutes(15))) {
            try {
                $this->reEngagement->recordActivity($user);
            } catch (Throwable $e) {
                // Never block authenticated API routes (e.g. missing reengagement column).
                Log::warning('TouchUserLastSeen failed', [
                    'user_id' => $user->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $next($request);
    }
}
