<?php

namespace App\Providers;

use App\Contracts\Identity\AddressVerificationDriverInterface;
use App\Contracts\Identity\IdentityVerificationDriverInterface;
use App\Services\Identity\Dojah\DojahAddressVerificationDriver;
use App\Services\Identity\Dojah\DojahHttp;
use App\Services\Identity\Dojah\DojahIdentityDriver;
use App\Services\Identity\NullAddressVerificationDriver;
use App\Services\Identity\NullIdentityDriver;
use App\Services\Identity\Prembbly\PrembblyHttp;
use App\Services\Identity\Prembbly\PrembblyIdentityDriver;
use App\Services\Identity\QoreIdIdentityDriver;
use Illuminate\Support\ServiceProvider;

class IdentityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(DojahHttp::class);
        $this->app->singleton(PrembblyHttp::class);

        $this->app->bind(IdentityVerificationDriverInterface::class, function (): IdentityVerificationDriverInterface {
            return match (strtolower((string) config('identity.driver', 'qoreid'))) {
                'dojah' => $this->app->make(DojahIdentityDriver::class),
                'prembbly' => $this->app->make(PrembblyIdentityDriver::class),
                'null', '' => $this->app->make(NullIdentityDriver::class),
                default => $this->app->make(QoreIdIdentityDriver::class),
            };
        });

        $this->app->bind(AddressVerificationDriverInterface::class, function (): AddressVerificationDriverInterface {
            $driver = strtolower((string) config('identity.address_driver', 'null'));
            if ($driver === 'dojah') {
                $appId = (string) config('services.dojah.app_id', '');
                $secret = (string) config('services.dojah.secret', '');
                if ($appId !== '' && $secret !== '') {
                    return $this->app->make(DojahAddressVerificationDriver::class);
                }
            }

            return $this->app->make(NullAddressVerificationDriver::class);
        });
    }
}
