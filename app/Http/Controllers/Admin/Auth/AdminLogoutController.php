<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Services\Admin\AdminAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class AdminLogoutController extends Controller
{
    public function destroy(Request $request, AdminAuthService $authService): RedirectResponse
    {
        $authService->logout();

        return redirect()->route('admin.login')->with('success', 'You have signed out.');
    }
}
