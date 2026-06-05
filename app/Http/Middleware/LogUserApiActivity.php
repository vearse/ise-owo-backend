<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Audit\UserActivityLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Logs authenticated customer/artisan API mutations (non-GET).
 */
final class LogUserApiActivity
{
    public function __construct(
        private UserActivityLogger $activityLog,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        if ($request->attributes->get('activity_logged') === true) {
            return $response;
        }

        $user = $request->user();
        if ($user === null) {
            return $response;
        }

        if (in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $response;
        }

        if ($response->getStatusCode() >= 500) {
            return $response;
        }

        $path = trim($request->path(), '/');
        if (str_starts_with($path, 'api/v1/admin/')) {
            return $response;
        }
        $action = 'api.'.str_replace(['/', '-'], ['.', '_'], $path);

        $this->activityLog->log($user, $action, null, [
            'method' => $request->method(),
            'path' => '/'.$path,
            'status' => $response->getStatusCode(),
        ]);

        return $response;
    }
}
