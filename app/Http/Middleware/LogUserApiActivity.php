<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Audit\AuditService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Logs authenticated customer/artisan API mutations (non-GET).
 */
final class LogUserApiActivity
{
    public function __construct(
        private AuditService $audit,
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

        $status = $response->getStatusCode();

        if ($status >= 500) {
            return $response;
        }

        if ($status >= 400 && ! in_array($status, [401, 403], true)) {
            return $response;
        }

        $path = trim($request->path(), '/');
        if (str_starts_with($path, 'api/v1/admin/')) {
            return $response;
        }

        if ($this->shouldSkipPath($path)) {
            return $response;
        }

        $action = $this->resolveActionKey($path);

        $this->audit->log(
            action: $action,
            auditable: null,
            actor: $user,
            metadata: [
                'method' => $request->method(),
                'path' => '/'.$path,
                'status' => $status,
            ],
        );

        return $response;
    }

    /**
     * Stable action key for activity logs (UUIDs → `{id}`).
     */
    private function resolveActionKey(string $path): string
    {
        $normalized = preg_replace(
            '/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/i',
            '{id}',
            $path
        ) ?? $path;

        return 'api.'.str_replace(['/', '-'], ['.', '_'], $normalized);
    }

    private function shouldSkipPath(string $path): bool
    {
        if (preg_match('#^api/v1/conversations(?:/|$)#', $path)) {
            return true;
        }

        return (bool) preg_match('#^api/v1/push-tokens(?:/|$)#', $path);
    }
}
