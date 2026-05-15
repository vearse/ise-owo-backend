<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JobIssueReport;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ReportedIssuesController extends Controller
{
    public function index(Request $request): Response
    {
        $perPage = (int) $request->input('per_page', 20);
        $perPage = max(5, min(100, $perPage));

        $q = JobIssueReport::query()
            ->with([
                'job:id,uuid,title,status,customer_id',
                'user:id,name,phone',
            ]);

        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            if ($term !== '') {
                $escaped = sprintf('%%%s%%', addcslashes($term, '\\%_'));
                $q->where(function ($w) use ($escaped): void {
                    $w->whereRaw('LOWER(job_issue_reports.description) LIKE LOWER(?)', [$escaped])
                        ->orWhere('job_issue_reports.category', 'like', $escaped)
                        ->orWhereHas('user', function ($uq) use ($escaped): void {
                            $uq->whereRaw('LOWER(name) LIKE LOWER(?)', [$escaped])
                                ->orWhere('phone', 'like', $escaped);
                        })
                        ->orWhereHas('job', function ($jq) use ($escaped): void {
                            $jq->whereRaw('LOWER(title) LIKE LOWER(?)', [$escaped])
                                ->orWhere('uuid', 'like', $escaped);
                        });
                });
            }
        }

        $reports = $q->orderByDesc('id')->paginate($perPage)->withQueryString();

        /** @phpstan-ignore-next-line */
        $reports->through(static function (JobIssueReport $r): array {
            $job = $r->job;

            return [
                'id' => $r->id,
                'created_at' => optional($r->created_at)->toIso8601String(),
                'category' => $r->category,
                'description' => $r->description,
                'resolution' => $r->resolution,
                'user' => $r->user
                    ? ['id' => $r->user->id, 'name' => $r->user->name, 'phone' => $r->user->phone]
                    : null,
                'job' => $job
                    ? [
                        'id' => $job->id,
                        'uuid' => $job->uuid,
                        'title' => $job->title,
                        'status' => is_object($job->status) ? $job->status->value : (string) $job->status,
                    ]
                    : null,
            ];
        });

        return Inertia::render('Admin/ReportedIssues/Index', [
            'reportsPaginator' => $reports,
            'filters' => [
                'search' => $request->input('search'),
                'per_page' => $perPage,
            ],
        ]);
    }
}
