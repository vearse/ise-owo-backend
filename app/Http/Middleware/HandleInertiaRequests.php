<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Admin;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * @var string
     */
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $adminUser = $request->user('admin');
        $adminShare = null;

        if ($adminUser instanceof Admin) {
            $adminShare = [
                'id' => $adminUser->id,
                'name' => $adminUser->name,
                'email' => $adminUser->email,
                'role' => $adminUser->primaryRoleName(),
                'permissions' => $adminUser->permissionNamesList(),
            ];
        }

        return [
            ...parent::share($request),
            'auth' => [
                'admin' => $adminShare,
            ],
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
        ];
    }
}
