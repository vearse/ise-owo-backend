<?php

namespace App\Providers;

use App\Events\ArtisanApproved;
use App\Listeners\SendArtisanApprovedPushNotification;
use App\Models\ArtisanProfile;
use App\Models\JobReview;
use App\Notifications\Channels\ExpoPushChannel;
use App\Observers\JobReviewObserver;
use App\Services\Artisan\ArtisanGrowthConfigRepository;
use App\Services\Artisan\ArtisanGrowthProgressService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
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
    }

    public function boot(): void
    {
        Route::bind('artisan', function (string $value): ArtisanProfile {
            return ArtisanProfile::query()->whereKey($value)->firstOrFail();
        });

        Notification::extend('expo', function ($app) {
            return $app->make(ExpoPushChannel::class);
        });

        Event::listen(ArtisanApproved::class, SendArtisanApprovedPushNotification::class);

        JobReview::observe(JobReviewObserver::class);
        RateLimiter::for('otp', function (Request $request) {
            return Limit::perMinute(30)->by('otp_ip:'.$request->ip());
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

        app(ArtisanGrowthConfigRepository::class)->assertValid();
    }
}
