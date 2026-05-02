<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Job;
use App\Models\User;
use App\Services\Admin\JobManualDispatchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AdminDispatchApiController extends Controller
{
    public function __construct(
        private JobManualDispatchService $dispatch,
    ) {}

    public function queue(Request $request): JsonResponse
    {
        $perPage = (int) $request->query('per_page', 25);

        return response()->success($this->dispatch->paginateUnassignedJobs($perPage));
    }

    public function candidates(Request $request): JsonResponse
    {
        $jobId = (int) $request->query('job_id', 0);
        abort_if($jobId <= 0, 422);

        $job = Job::query()->findOrFail($jobId);

        return response()->success([
            'candidates' => $this->dispatch->candidatesForJob($job)->all(),
        ]);
    }

    public function assign(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();

        $data = $request->validate([
            'artisan_user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $artisan = User::query()->findOrFail((int) $data['artisan_user_id']);

        /** @var User $actor */
        $actor = $request->user();
        abort_if(! $actor->isAdmin(), 403);

        $fresh = $this->dispatch->assignArtisan($job, $artisan, $actor);

        return response()->success($fresh, 'Artisan assigned.');
    }
}
