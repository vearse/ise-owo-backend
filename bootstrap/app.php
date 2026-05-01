<?php

use App\Exceptions\RenderJsonExceptions;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
        ]);
        $middleware->alias([
            'artisan.complete' => \App\Http\Middleware\EnsureArtisanProfileComplete::class,
            'artisan' => \App\Http\Middleware\EnsureUserIsArtisan::class,
            'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,
            'optional.sanctum' => \App\Http\Middleware\OptionalSanctumAuthentication::class,
        ]);
    })
    ->withSchedule(function (\Illuminate\Console\Scheduling\Schedule $schedule): void {
        $schedule->command('plans:send-due')->everyFiveMinutes();
        $schedule->command('reengagement:dispatch')->daily();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        RenderJsonExceptions::register($exceptions);
    })->create();
