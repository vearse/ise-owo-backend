<?php

namespace App\Providers;

use App\Events\ArtisanApproved;
use App\Events\Auth\NewDeviceLoginDetected;
use App\Events\Auth\TrustedDeviceAdded;
use App\Listeners\Auth\SendTrustedDeviceAlerts;
use App\Listeners\SendArtisanApprovedPushNotification;
use App\Models\Admin;
use App\Models\ArtisanProfile;
use App\Models\JobReview;
use App\Notifications\Channels\ExpoPushChannel;
use App\Observers\JobReviewObserver;
use App\Services\Artisan\ArtisanGrowthConfigRepository;
use App\Services\Artisan\ArtisanGrowthProgressService;
use App\Contracts\VideoCdn\VideoCdnDriver;
use App\Services\Audit\AuditLogQueryService;
use App\Services\Audit\AuditService;
use App\Services\VideoCdn\Drivers\BunnyStreamDriver;
use App\Services\VideoCdn\Drivers\NullVideoDriver;
use App\Services\VideoCdn\VideoCdnManager;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->register(ResponseServiceProvider::class);
        $this->app->register(SmsServiceProvider::class);

        $this->app->singleton(ArtisanGrowthConfigRepository::class);
        $this->app->singleton(ArtisanGrowthProgressService::class);
        $this->app->singleton(AuditService::class);
        $this->app->singleton(AuditLogQueryService::class);
        $this->app->singleton(BunnyStreamDriver::class);
        $this->app->singleton(NullVideoDriver::class);
        $this->app->singleton(VideoCdnManager::class);
        $this->app->bind(VideoCdnDriver::class, fn ($app) => $app->make(VideoCdnManager::class)->driver());
    }

    public function boot(): void
    {
        /** Full access for panel super-admin (matches new permissions without re-seeding roles). */
        Gate::before(function (?\Illuminate\Contracts\Auth\Authenticatable $user, string $ability): ?bool {
            if (! $user instanceof Admin) {
                return null;
            }

            if ($user->hasRole('super_admin')) {
                return true;
            }

            return null;
        });

        Route::bind('artisan', function (string $value): ArtisanProfile {
            return ArtisanProfile::query()->whereKey($value)->firstOrFail();
        });

        Notification::extend('expo', function ($app) {
            return $app->make(ExpoPushChannel::class);
        });

        Event::listen(ArtisanApproved::class, SendArtisanApprovedPushNotification::class);
        Event::listen(NewDeviceLoginDetected::class, [SendTrustedDeviceAlerts::class, 'handleNewDeviceLogin']);
        Event::listen(TrustedDeviceAdded::class, [SendTrustedDeviceAlerts::class, 'handleTrustedDeviceAdded']);

        JobReview::observe(JobReviewObserver::class);
        RateLimiter::for('otp', function (Request $request) {
            return Limit::perMinute(30)->by('otp_ip:'.$request->ip());
        });

        RateLimiter::for('otp_verify', function (Request $request) {
            $phone = strtolower(trim((string) $request->input('phone', '')));

            return Limit::perMinute(15)->by('otp_verify:'.$request->ip().'|'.$phone);
        });

        RateLimiter::for('auth', function (Request $request) {
            $key = strtolower(trim((string) ($request->input('email') ?? $request->input('phone') ?? '')));

            return Limit::perMinute(15)->by('auth:'.$request->ip().'|'.$key);
        });

        RateLimiter::for('public_lookups', function (Request $request) {
            return Limit::perMinute(120)->by('public_lookups:'.$request->ip());
        });

        RateLimiter::for('artisan_browse', function (Request $request) {
            return Limit::perMinute(90)->by((string) $request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('nin', function (Request $request) {
            return Limit::perMinute(5)->by((string) $request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('address_verify', function (Request $request) {
            return Limit::perMinute(10)->by((string) $request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('publish_job', function (Request $request) {
            return Limit::perMinute(10)->by((string) $request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('admin-login', function (Request $request) {
            return Limit::perMinute(5)->by(
                strtolower($request->input('email', '')).'|'.$request->ip()
            );
        });

        RateLimiter::for('push_tokens', function (Request $request) {
            return Limit::perMinute(30)->by((string) $request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('upload_confirm', function (Request $request) {
            return Limit::perMinute(45)->by((string) $request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('upload_config', function (Request $request) {
            return Limit::perMinute(120)->by((string) $request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('growth', function (Request $request) {
            return Limit::perMinute(120)->by((string) $request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('sos_start', function (Request $request) {
            return Limit::perMinute(5)->by((string) $request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('sos_ping', function (Request $request) {
            return Limit::perMinute(120)->by((string) $request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('unlock', function (Request $request) {
            return Limit::perMinute(10)->by((string) $request->user()?->id ?: 'guest:'.$request->ip());
        });

        RateLimiter::for('account_deletion', function (Request $request) {
            $phone = strtolower(trim((string) $request->input('phone', '')));
            if ($phone === '' && $request->user()) {
                $phone = strtolower(trim((string) $request->user()->phone));
            }

            return [
                Limit::perHour(5)->by('account_deletion_ip:'.$request->ip()),
                Limit::perDay(3)->by('account_deletion_phone:'.($phone !== '' ? $phone : 'user:'.($request->user()?->id ?? 'guest'))),
            ];
        });

        RateLimiter::for('chat_send', function (Request $request) {
            return Limit::perMinute(30)->by((string) $request->user()?->id ?: 'guest:'.$request->ip());
        });

        RateLimiter::for('payments', function (Request $request) {
            return Limit::perMinute(20)->by((string) $request->user()?->id ?: 'guest:'.$request->ip());
        });

        app(ArtisanGrowthConfigRepository::class)->assertValid();
    }
}
