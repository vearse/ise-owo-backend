<?php

namespace App\Exceptions;

use App\Exceptions\CashLimitBlockedException;
use App\Helpers\TranslateTextHelper;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response as HttpFoundationResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

final class RenderJsonExceptions
{
    public static function register(Exceptions $exceptions): void
    {
        $exceptions->shouldRenderJsonWhen(fn (Request $request, Throwable $e): bool => self::wantsJson($request));

        $exceptions->renderable(function (CashLimitBlockedException $e, Request $request) {
            if (! self::wantsJson($request)) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => TranslateTextHelper::translate($e->getMessage()),
                'code' => 'cash_limit_blocked',
                'cash_limit' => $e->cashLimit,
            ], HttpFoundationResponse::HTTP_UNPROCESSABLE_ENTITY);
        });

        $exceptions->renderable(function (ValidationException $e, Request $request) {
            if (! self::wantsJson($request)) {
                return null;
            }

            $translatedErrors = collect($e->errors())->mapWithKeys(fn (array $messages, string $field) => [
                $field => array_map([TranslateTextHelper::class, 'translate'], $messages),
            ])->all();

            $firstMessage = collect($e->errors())->flatten()->first();
            $summaryMessage = is_string($firstMessage) && $firstMessage !== ''
                ? $firstMessage
                : 'Validation failed';

            return response()->unprocessableEntity(
                $summaryMessage,
                $translatedErrors
            );
        });

        $exceptions->renderable(function (AuthenticationException $e, Request $request) {
            if (! self::wantsJson($request)) {
                return null;
            }

            return response()->unauthorized($e->getMessage() ?: 'Unauthenticated.');
        });

        $exceptions->renderable(function (HttpExceptionInterface $e, Request $request) {
            if (! self::wantsJson($request)) {
                return null;
            }

            $status = $e->getStatusCode();
            $message = $e->getMessage();

            return match ($status) {
                HttpFoundationResponse::HTTP_BAD_REQUEST => response()->badRequest($message ?: 'Bad request'),
                HttpFoundationResponse::HTTP_UNAUTHORIZED => response()->unauthorized($message ?: 'Unauthorized'),
                HttpFoundationResponse::HTTP_FORBIDDEN => response()->forbidden($message ?: 'Forbidden'),
                HttpFoundationResponse::HTTP_NOT_FOUND => response()->notFound($message ?: 'Resource not found'),
                HttpFoundationResponse::HTTP_METHOD_NOT_ALLOWED => response()->methodNotAllowed($message ?: 'Method Not Allowed'),
                HttpFoundationResponse::HTTP_UNPROCESSABLE_ENTITY => response()->unprocessableEntity($message ?: 'Unprocessable entity'),
                HttpFoundationResponse::HTTP_TOO_MANY_REQUESTS => response()->tooManyRequests($message ?: 'Too many requests'),
                default => $status >= 500
                    ? response()->serverError(self::serverErrorMessage($message))
                    : response()->error($message ?: 'An error occurred', $status),
            };
        });

        $exceptions->renderable(function (Throwable $e, Request $request) {
            if (! self::wantsJson($request)) {
                return null;
            }

            if ($e instanceof HttpExceptionInterface) {
                return null;
            }

            if ($e instanceof HttpResponseException) {
                return null;
            }

            return response()->serverError(self::serverErrorMessage($e->getMessage()));
        });
    }

    private static function wantsJson(Request $request): bool
    {
        if ($request->header('X-Inertia') === 'true') {
            return false;
        }

        if ($request->expectsJson()) {
            return true;
        }

        // Browser navigations (e.g. opening file_url in a new tab) send Accept: text/html, not JSON.
        // All Laravel routes under the default /api prefix must still get JSON errors — otherwise
        // AuthenticationException falls through to redirect()->guest(route('login')), which is not
        // defined for this API-only app and surfaces as "Route [login] not defined."
        $first = strtolower(explode('/', trim($request->path(), '/'), 2)[0] ?? '');

        return $first === 'api';
    }

    private static function serverErrorMessage(?string $message): string
    {
        if (config('app.debug') && $message !== null && $message !== '') {
            return $message;
        }

        return 'Internal server error';
    }
}
