<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\AdminDailyReviewService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class DailyReviewController extends Controller
{
    public function __construct(
        private AdminDailyReviewService $dailyReview,
    ) {}

    public function index(Request $request): Response
    {
        $admin = $request->user('admin');
        abort_unless($admin && ($admin->can('jobs.view') || $admin->can('users.view')), 403);

        $overview = $this->dailyReview->monthOverview(
            $admin,
            $request->string('month')->toString() ?: null,
            $request->string('date')->toString() ?: null,
        );

        return Inertia::render('Admin/DailyReview/Index', $overview);
    }
}
