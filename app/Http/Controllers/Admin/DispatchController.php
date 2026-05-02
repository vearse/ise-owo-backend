<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Job;
use App\Models\User;
use App\Services\Admin\JobManualDispatchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

final class DispatchController extends Controller
{
    public function __construct(
        private JobManualDispatchService $dispatch,
    ) {}

    public function index(Request $request): Response
    {
        $paginator = $this->dispatch->paginateUnassignedJobs((int) $request->input('per_page', 25));

        return Inertia::render('Admin/Dispatch/Index', [
            'unassignedPaginator' => $paginator,
        ]);
    }

    public function candidates(Request $request): JsonResponse
    {
        $jobId = (int) $request->query('job_id', 0);
        abort_if($jobId <= 0, 422);

        $job = Job::query()->findOrFail($jobId);
        $payload = ['candidates' => $this->dispatch->candidatesForJob($job)->all()];

        return response()->json($payload);
    }

    public function assign(Request $request, Job $job): RedirectResponse
    {
        $data = $request->validate([
            'artisan_user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $artisanUser = User::query()->findOrFail((int) $data['artisan_user_id']);
        /** @var \App\Models\Admin $admin */
        $admin = Auth::guard('admin')->user();

        $this->dispatch->assignArtisan($job, $artisanUser, $admin);

        return redirect()->back()->with('success', 'Artisan assigned.');
    }
}
