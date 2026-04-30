<?php

namespace App\Providers;

use App\Contracts\Sms\SmsDriverInterface;
use App\Services\Sms\SmsService;
use App\Services\Sms\Termii\TermiiHttpClient;
use App\Services\Sms\Termii\TermiiSmsDriver;
use Illuminate\Contracts\Support\DeferrableProvider;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class SmsServiceProvider extends ServiceProvider implements DeferrableProvider
{
    public function register(): void
    {
        $this->app->singleton(TermiiHttpClient::class);
        $this->app->singleton(TermiiSmsDriver::class);

        $this->app->bind(SmsDriverInterface::class, function ($app): SmsDriverInterface {
            return match (config('nokalert.sms.default_provider', 'termii')) {
                'termii' => $app->make(TermiiSmsDriver::class),
                default => throw new RuntimeException(
                    'Unsupported SMS provider: '.(string) config('nokalert.sms.default_provider')
                ),
            };
        });

        $this->app->singleton(SmsService::class);
    }

    /**
     * @return array<int, class-string>
     */
    public function provides(): array
    {
        return [
            TermiiHttpClient::class,
            TermiiSmsDriver::class,
            SmsDriverInterface::class,
            SmsService::class,
        ];
    }
}
