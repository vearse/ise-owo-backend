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

        $action = $this->resolveActionKey($path);

        $this->activityLog->log($user, $action, null, [
            'method' => $request->method(),
            'path' => '/'.$path,
            'status' => $response->getStatusCode(),
        ]);

        return $response;
    }

    /**
     * Stable, length-safe action key for activity logs (UUIDs → `{id}`).
     */
    private function resolveActionKey(string $path): string
    {
        $normalized = preg_replace(
            '/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/i',
            '{id}',
            $path
        ) ?? $path;

        $action = 'api.'.str_replace(['/', '-'], ['.', '_'], $normalized);

        return strlen($action) > 64 ? substr($action, 0, 64) : $action;
    }
}
