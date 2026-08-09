<?php

declare(strict_types=1);

use App\Exceptions\RenderInertiaExceptions;
use App\Exceptions\RenderJsonExceptions;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\EnsureAdminAccess;
use App\Http\Middleware\EnsureArtisanProfileComplete;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\EnsureUserIsArtisan;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\OptionalSanctumAuthentication;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: [
            __DIR__.'/../routes/web.php',
            __DIR__.'/../routes/admin.php',
        ],
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withBroadcasting(
        __DIR__.'/../routes/channels.php',
        ['prefix' => 'api', 'middleware' => ['api', 'auth:sanctum', EnsureUserIsActive::class]],
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->web(append: [
            HandleInertiaRequests::class,
        ]);

        $middleware->redirectGuestsTo(static function (Request $request): string {
            return $request->segment(1) === 'admin'
                ? route('admin.login')
                : '/';
        });

        $middleware->redirectUsersTo(static function (Request $request): string {
            return $request->routeIs('admin.login') ? route('admin.dashboard') : '/';
        });

        $middleware->alias([
            'artisan.complete' => EnsureArtisanProfileComplete::class,
            'artisan' => EnsureUserIsArtisan::class,
            'admin' => EnsureUserIsAdmin::class,
            'optional.sanctum' => OptionalSanctumAuthentication::class,
            'ensure.admin' => EnsureAdminAccess::class,
            'user.active' => EnsureUserIsActive::class,
            'permission' => PermissionMiddleware::class,
            'role' => RoleMiddleware::class,
            'log.api.activity' => \App\Http\Middleware\LogUserApiActivity::class,
            'pin.money' => \App\Http\Middleware\RequirePinForMoney::class,
        ]);
    })
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->command('plans:send-due')->everyFiveMinutes();
        $schedule->command('chat:close-expired-wind-downs')->everyFiveMinutes();
        $schedule->command('pre-booking:expire-stale')->hourly();
        $schedule->command('pre-booking:expiry-nudge')->hourly();
        $schedule->command('reengagement:dispatch')
            ->daily()
            ->when(fn (): bool => (bool) config('reengagement.enabled', false));
        $schedule->command('artisan-profile-nudge:dispatch')->daily();
        $schedule->command('showcase:expire-due')->everyFiveMinutes();
        $schedule->command('video:sync-processing')->everyMinute();
        $schedule->command('showcase:prune-failed-uploads')->daily();
        $schedule->command('media:prune-abandoned-direct-uploads')->daily();
        $schedule->command('jobs:cancel-stale-dispatching')->hourly();
        $schedule->command('recurring:process-daily')->dailyAt('06:00')->timezone('Africa/Lagos');
        $schedule->command('escrow:release-due')->hourly();
        $schedule->command('earnings:maturation')->everyFifteenMinutes();
        $schedule->command('strikes:process-expirations')->everyThirtyMinutes();
        $schedule->command('recurring:bill-due')->dailyAt('05:00')->timezone('Africa/Lagos');
        $schedule->command('payments:reconcile')->everyFifteenMinutes();
        $schedule->command('horizon:snapshot')->everyFiveMinutes();
        $schedule->job(new \App\Jobs\Guarantor\SendGuarantorReminderJob)->hourly();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        RenderInertiaExceptions::register($exceptions);
        RenderJsonExceptions::register($exceptions);
    })->create();
