<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\JobDisputeNoteVisibility;
use App\Enums\JobDisputeStatus;
use App\Http\Controllers\Controller;
use App\Models\JobDispute;
use App\Services\Jobs\JobDisputeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class AdminDisputeController extends Controller
{
    public function __construct(
        private JobDisputeService $disputes,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 25), 1), 80);
        $status = JobDisputeStatus::tryFrom(strtolower((string) $request->query('status', '')));

        $q = JobDispute::query()
            ->with(['job:id,uuid,title,status'])
            ->orderByDesc('id');

        if ($status instanceof JobDisputeStatus) {
            $q->where('status', $status);
        }

        $paginator = $q->paginate($perPage);

        return response()->success($paginator);
    }

    public function show(string $uuid): JsonResponse
    {
        $dispute = JobDispute::query()->where('uuid', $uuid)->first();
        if (! $dispute) {
            return response()->notFound('Dispute not found.');
        }

        $dispute->load(['notes', 'raisedBy:id,name', 'job:id,uuid,title']);

        return response()->success($dispute);
    }

    public function update(Request $request, string $uuid): JsonResponse
    {
        $dispute = JobDispute::query()->where('uuid', $uuid)->first();
        if (! $dispute) {
            return response()->notFound('Dispute not found.');
        }

        $data = $request->validate([
            'assigned_user_id' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
            'status' => ['sometimes', 'nullable', Rule::enum(JobDisputeStatus::class)],
        ]);

        if (isset($data['assigned_user_id'])) {
            $this->disputes->assignStaff($dispute, $dispute->assigned_admin_id, $data['assigned_user_id']);
        }

        $statusEnum = isset($data['status']) ? $data['status'] : null;
        if ($statusEnum instanceof JobDisputeStatus && $statusEnum !== JobDisputeStatus::Resolved) {
            $this->disputes->transitionDispute($dispute, $statusEnum);
            $dispute->refresh();
        }

        return response()->success($dispute->fresh(['notes', 'job:id,uuid,title']));
    }

    public function resolve(Request $request, string $uuid): JsonResponse
    {
        $dispute = JobDispute::query()->where('uuid', $uuid)->first();
        if (! $dispute) {
            return response()->notFound('Dispute not found.');
        }

        $data = $request->validate([
            'resolution_summary' => ['required', 'string', 'max:10000'],
        ]);

        /** @var \App\Models\Job $job */
        $job = $dispute->job()->firstOrFail();

        $out = $this->disputes->resolve($dispute, $job, $data['resolution_summary'], null, $request->user());

        return response()->success($out, 'Dispute resolved.');
    }

    public function storeNote(Request $request, string $uuid): JsonResponse
    {
        $dispute = JobDispute::query()->where('uuid', $uuid)->first();
        if (! $dispute) {
            return response()->notFound('Dispute not found.');
        }

        $data = $request->validate([
            'body' => ['required', 'string', 'max:20000'],
            'visibility' => ['required', Rule::enum(JobDisputeNoteVisibility::class)],
        ]);

        /** @var JobDisputeNoteVisibility $vis */
        $vis = $data['visibility'];

        $note = $this->disputes->addNote($dispute, $data['body'], $vis, null, $request->user());

        return response()->success($note, 'Note added.', 201);
    }
}
