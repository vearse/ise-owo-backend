<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

final class RenderInertiaExceptions
{
    public static function register(Exceptions $exceptions): void
    {
        $exceptions->renderable(function (AuthenticationException $e, Request $request) {
            if (! self::shouldRenderInertiaError($request)) {
                return null;
            }

            return self::unauthorizedResponse($request);
        });

        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) {
            if ($response->getStatusCode() !== Response::HTTP_UNAUTHORIZED) {
                return $response;
            }

            if (! self::shouldRenderInertiaError($request)) {
                return $response;
            }

            return self::unauthorizedResponse($request);
        });
    }

    private static function shouldRenderInertiaError(Request $request): bool
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return false;
        }

        return $request->header('X-Inertia') === 'true';
    }

    private static function unauthorizedResponse(Request $request): Response
    {
        return Inertia::render('Errors/Unauthorized')
            ->toResponse($request)
            ->setStatusCode(Response::HTTP_UNAUTHORIZED);
    }
}
