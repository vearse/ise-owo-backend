<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Reports;

use App\Http\Controllers\Controller;
use App\Models\State;
use App\Services\Admin\AdminArtisanReportAggregator;
use App\Services\Admin\AdminReportExportService;
use App\Services\Admin\AdminReportSummaryService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ReportController extends Controller
{
    public function index(Request $request, AdminReportSummaryService $summary): Response
    {
        $validated = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $from = isset($validated['date_from'])
            ? Carbon::parse($validated['date_from'])->startOfDay()
            : Carbon::now()->subMonth()->startOfDay();
        $to = isset($validated['date_to'])
            ? Carbon::parse($validated['date_to'])->endOfDay()
            : Carbon::now()->endOfDay();

        return Inertia::render('Admin/Reports/Index', [
            'defaults' => [
                'date_from' => $from->format('Y-m-d'),
                'date_to' => $to->format('Y-m-d'),
            ],
            'summary' => $summary->countsForRange($from, $to),
        ]);
    }

    public function statistics(Request $request, AdminArtisanReportAggregator $artisanReports): Response
    {
        $profileStatus = $artisanReports->normalizeProfileStatus($request->input('profile_status'));
        $stateId = $artisanReports->normalizeStateId($request->input('state_id'));

        $byCategory = $artisanReports->artisansByCategory($profileStatus, $stateId);
        $byService = $artisanReports->artisanServicesWithCategory($profileStatus, $stateId);
        $byState = $stateId === null ? $artisanReports->artisansByState($profileStatus) : [];
        $byLga = $stateId !== null ? $artisanReports->artisansByLga($profileStatus, $stateId) : [];

        $selectedState = $stateId !== null
            ? State::query()->whereKey($stateId)->first(['id', 'name'])
            : null;

        return Inertia::render('Admin/Reports/Statistics', [
            'artisan_stats' => [
                'profile_status' => $profileStatus ?? '',
                'state_id' => $stateId ?? '',
                'state_name' => $selectedState?->name,
                'summary' => $artisanReports->summary($profileStatus, $byCategory, $byService, $byState, $stateId, $byLga),
                'by_category' => $byCategory,
                'by_service' => $byService,
                'by_state' => $byState,
                'by_lga' => $byLga,
            ],
            'states' => State::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function export(Request $request, string $type, AdminReportExportService $exports): StreamedResponse
    {
        $validated = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $from = isset($validated['date_from'])
            ? Carbon::parse($validated['date_from'])->startOfDay()
            : Carbon::now()->subMonth()->startOfDay();
        $to = isset($validated['date_to'])
            ? Carbon::parse($validated['date_to'])->endOfDay()
            : Carbon::now()->endOfDay();

        return match (strtolower($type)) {
            'jobs' => $exports->jobsCsv($from, $to),
            'artisans' => $exports->artisansCsv($from, $to),
            'customers' => $exports->customersCsv($from, $to),
            default => abort(404),
        };
    }
}
