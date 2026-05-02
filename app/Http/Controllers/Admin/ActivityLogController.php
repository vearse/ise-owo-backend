<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;

final class ActivityLogController extends Controller
{
    public function index(Request $request): Response
    {
        $perPage = min(100, max(10, (int) $request->input('per_page', 50)));

        $paginator = Activity::query()
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('Admin/Activity/Index', [
            'activitiesPaginator' => $paginator,
        ]);
    }
}
