<?php

namespace App\Providers;

use App\Models\JobReview;
use App\Notifications\Channels\ExpoPushChannel;
use App\Observers\JobReviewObserver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->register(ResponseServiceProvider::class);
        $this->app->register(SmsServiceProvider::class);
    }

    public function boot(): void
    {
        Notification::extend('expo', function ($app) {
            return $app->make(ExpoPushChannel::class);
        });

        JobReview::observe(JobReviewObserver::class);
        RateLimiter::for('otp', function (Request $request) {
            $phone = (string) $request->input('phone', '');

            return Limit::perHour(3)->by($phone !== '' ? 'otp:'.$phone : $request->ip());
        });

        RateLimiter::for('nin', function (Request $request) {
            return Limit::perMinute(5)->by((string) $request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('publish_job', function (Request $request) {
            return Limit::perMinute(10)->by((string) $request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('push_tokens', function (Request $request) {
            return Limit::perMinute(30)->by((string) $request->user()?->id ?: $request->ip());
        });
    }
}
