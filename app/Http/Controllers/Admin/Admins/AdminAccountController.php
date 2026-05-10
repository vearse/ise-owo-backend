<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Admins;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class AdminAccountController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Admins/Index', []);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Admins/Form', []);
    }

    public function store(Request $request): RedirectResponse
    {
        unset($request);

        return redirect()->route('admin.admins.index');
    }

    public function edit(Admin $admin): Response
    {
        unset($admin);

        return Inertia::render('Admin/Admins/Form', []);
    }

    public function update(Request $request, Admin $admin): RedirectResponse
    {
        unset($request, $admin);

        return redirect()->route('admin.admins.index');
    }

    public function suspend(Admin $admin): RedirectResponse
    {
        unset($admin);

        return redirect()->route('admin.admins.index');
    }
}
