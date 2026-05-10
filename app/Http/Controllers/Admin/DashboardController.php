<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Services\Admin\AdminDashboardAggregator;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

final class DashboardController extends Controller
{
    public function __construct(
        private AdminDashboardAggregator $dashboard,
    ) {}

    public function index(): Response
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        return Inertia::render('Admin/Dashboard/Index', $this->dashboard->overview($admin));
    }
}
