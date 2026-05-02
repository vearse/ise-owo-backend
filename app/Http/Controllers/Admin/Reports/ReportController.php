<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Reports;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        unset($request);

        return Inertia::render('Admin/Reports/Index', []);
    }

    public function export(Request $request, string $type): RedirectResponse
    {
        unset($request, $type);

        return redirect()->route('admin.reports.index');
    }
}
