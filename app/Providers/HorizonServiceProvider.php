<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Horizon\Horizon;
use Laravel\Horizon\HorizonApplicationServiceProvider;

class HorizonServiceProvider extends HorizonApplicationServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        Horizon::auth(function (Request $request): bool {
            if (app()->environment('local')) {
                return true;
            }

            $admin = Auth::guard('admin')->user();

            return $admin instanceof Admin && $admin->is_active;
        });
    }

    /**
     * Non-local fallback; {@see Horizon::auth()} uses the admin guard above.
     */
    protected function gate(): void
    {
        // Intentionally unused — authorization is handled in boot().
    }
}
