<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Audit\AuditLogQueryService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ActivityLogController extends Controller
{
    public function __construct(
        private AuditLogQueryService $auditQuery,
    ) {}

    public function index(Request $request): Response
    {
        $paginator = $this->auditQuery->paginatedForAdmin($request);

        $paginator->setCollection(
            collect($this->auditQuery->formatForAdminUi($paginator->items()))
        );

        return Inertia::render('Admin/Activity/Index', [
            'activitiesPaginator' => $paginator,
            'filters' => [
                'action' => $request->input('action'),
                'actor_type' => $request->input('actor_type'),
                'from' => $request->input('from'),
                'to' => $request->input('to'),
                'search' => $request->input('search'),
            ],
        ]);
    }
}
