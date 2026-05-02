<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Jobs;

use App\Http\Controllers\Controller;
use App\Models\Job;
use App\Models\ServiceCategory;
use App\Services\Admin\AdminJobIndexQuery;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class JobController extends Controller
{
    public function index(Request $request, AdminJobIndexQuery $queries): Response
    {
        $paginator = $queries->paginate($request);

        return Inertia::render('Admin/Jobs/Index', [
            'jobsPaginator' => $paginator,
            'filters' => [
                'search' => $request->input('search'),
                'status' => $request->input('status'),
                'assignment' => $request->input('assignment'),
                'publication_status' => $request->input('publication_status'),
                'service_category_id' => $request->input('service_category_id'),
                'per_page' => $request->input('per_page', 20),
            ],
            'serviceCategories' => ServiceCategory::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(Job $job): Response
    {
        $job->loadMissing([
            'customer',
            'artisan',
            'service',
            'servicePackage',
            'serviceCategory',
            'state',
            'lga',
        ]);

        return Inertia::render('Admin/Jobs/Show', ['job' => $job]);
    }
}
