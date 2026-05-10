<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\JobDisputeNoteVisibility;
use App\Enums\JobDisputeStatus;
use App\Http\Controllers\Controller;
use App\Models\Job;
use App\Models\JobDispute;
use App\Services\Jobs\JobDisputeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class JobDisputeController extends Controller
{
    public function __construct(
        private JobDisputeService $disputes,
    ) {}

    public function index(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        if ($job->isDraft() && (int) $request->user()->id !== (int) $job->customer_id) {
            throw new NotFoundHttpException;
        }

        $this->authorize('viewDisputes', $job);

        $rows = JobDispute::query()
            ->where('job_id', $job->id)
            ->with([
                'notes' => fn ($q) => $q->where('visibility', JobDisputeNoteVisibility::Parties->value)
                    ->orderBy('created_at'),
            ])
            ->orderByDesc('id')
            ->get();

        $payload = $rows->map(function (JobDispute $d): array {
            return [
                'uuid' => $d->uuid,
                'status' => $d->status instanceof JobDisputeStatus ? $d->status->value : (string) $d->status,
                'category' => $d->category,
                'title' => $d->title,
                'description' => $d->description,
                'resolution_summary' => $d->resolution_summary,
                'resolved_at' => $d->resolved_at,
                'created_at' => $d->created_at,
                'notes' => $d->notes->map(fn ($n): array => [
                    'body' => $n->body,
                    'created_at' => $n->created_at,
                ])->values()->all(),
            ];
        });

        return response()->success($payload);
    }

    public function store(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        if ($job->isDraft() && (int) $request->user()->id !== (int) $job->customer_id) {
            throw new NotFoundHttpException;
        }

        $this->authorize('raiseDispute', $job);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:191'],
            'description' => ['required', 'string', 'max:10000'],
            'category' => ['nullable', 'string', 'max:64'],
        ]);

        info(['data' => $data]);

        $dispute = $this->disputes->raise($job, $request->user(), [
            'title' => $data['title'],
            'description' => $data['description'],
            'category' => $data['category'] ?? null,
        ]);

        return response()->success([
            'uuid' => $dispute->uuid,
            'status' => JobDisputeStatus::Open->value,
        ], 'Dispute opened.', 201);
    }
}
