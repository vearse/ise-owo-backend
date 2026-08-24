<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Showcase;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\ShowcaseReport;
use App\Models\ShowcaseVideo;
use App\Services\Audit\AuditService;
use App\Services\Showcase\ShowcaseModerationService;
use App\Services\Showcase\ShowcaseSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ShowcaseModerationController extends Controller
{
    public function __construct(
        private ShowcaseModerationService $moderation,
        private AuditService $audit,
    ) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user('admin')?->can('jobs.view'), 403);

        $status = (string) $request->query('status', 'active');

        return Inertia::render('Admin/Showcase/Index', [
            'status' => $status,
            'videosPaginator' => $this->moderation->paginateVideos($status, (int) $request->query('per_page', 20)),
            'reportsPaginator' => $this->moderation->paginateReports((int) $request->query('reports_per_page', 20)),
            'showcase_lifetime_hours' => ShowcaseSettings::lifetimeHours(),
            'showcase_open' => AppSetting::getBool(
                AppSetting::KEY_SHOWCASE_OPEN,
                AppSetting::DEFAULT_SHOWCASE_OPEN,
            ),
            'showcase_opens_at' => AppSetting::getString(AppSetting::KEY_SHOWCASE_OPENS_AT, ''),
            'canUpdateLifetime' => (bool) $request->user('admin')?->can('platform_settings.update'),
        ]);
    }

    public function updateLifetime(Request $request): RedirectResponse
    {
        abort_unless($request->user('admin')?->can('platform_settings.update'), 403);

        $data = $request->validate([
            'showcase_lifetime_hours' => ['required', 'integer', 'min:1', 'max:720'],
        ]);

        AppSetting::putInt(
            AppSetting::KEY_SHOWCASE_LIFETIME_HOURS,
            (int) $data['showcase_lifetime_hours'],
        );

        $admin = $request->user('admin');
        if ($admin !== null) {
            $this->audit->log(
                action: 'admin.showcase.lifetime_updated',
                actor: $admin,
                metadata: $data,
            );
        }

        return back()->with('success', 'Showcase lifetime updated.');
    }

    public function updateAvailability(Request $request): RedirectResponse
    {
        abort_unless($request->user('admin')?->can('platform_settings.update'), 403);

        $data = $request->validate([
            'showcase_open' => ['required', 'boolean'],
            'showcase_opens_at' => ['nullable', 'string', 'max:64'],
        ]);

        $opensAtRaw = trim((string) ($data['showcase_opens_at'] ?? ''));
        if ($opensAtRaw !== '') {
            try {
                $opensAtRaw = \Carbon\CarbonImmutable::parse($opensAtRaw)->toIso8601String();
            } catch (\Throwable) {
                return back()->withErrors([
                    'showcase_opens_at' => 'Enter a valid date and time for Showcase open.',
                ]);
            }
        }

        AppSetting::putBool(
            AppSetting::KEY_SHOWCASE_OPEN,
            (bool) $data['showcase_open'],
        );
        AppSetting::putString(AppSetting::KEY_SHOWCASE_OPENS_AT, $opensAtRaw);

        $admin = $request->user('admin');
        if ($admin !== null) {
            $this->audit->log(
                action: 'admin.showcase.availability_updated',
                actor: $admin,
                metadata: [
                    'showcase_open' => (bool) $data['showcase_open'],
                    'showcase_opens_at' => $opensAtRaw,
                ],
            );
        }

        return back()->with('success', 'Showcase availability updated.');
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
