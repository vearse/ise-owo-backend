<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Showcase;

use App\Http\Controllers\Controller;
use App\Models\ShowcaseReport;
use App\Models\ShowcaseVideo;
use App\Services\Showcase\ShowcaseModerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ShowcaseModerationController extends Controller
{
    public function __construct(
        private ShowcaseModerationService $moderation,
    ) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user('admin')?->can('jobs.view'), 403);

        $status = (string) $request->query('status', 'active');

        return Inertia::render('Admin/Showcase/Index', [
            'status' => $status,
            'videosPaginator' => $this->moderation->paginateVideos($status, (int) $request->query('per_page', 20)),
            'reportsPaginator' => $this->moderation->paginateReports((int) $request->query('reports_per_page', 20)),
        ]);
    }

    public function remove(Request $request, string $uuid): RedirectResponse
    {
        abort_unless($request->user('admin')?->can('jobs.view'), 403);

        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $video = ShowcaseVideo::query()->where('uuid', $uuid)->firstOrFail();
        $this->moderation->remove($video, $request->user('admin'), $data['reason'] ?? null);

        return back()->with('success', 'Showcase removed.');
    }

    public function dismissReport(Request $request, int $id): RedirectResponse
    {
        abort_unless($request->user('admin')?->can('jobs.view'), 403);

        $data = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $report = ShowcaseReport::query()->findOrFail($id);
        $this->moderation->dismissReport($report, $request->user('admin'), $data['admin_notes'] ?? null);

        return back()->with('success', 'Report dismissed.');
    }
}
