<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Job;
use App\Models\State;
use App\Models\User;
use App\Services\Admin\JobManualDispatchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        $preselect = $request->query('job_id');
        $initialJobId = null;
        if ($preselect !== null && $preselect !== '') {
            $parsed = (int) $preselect;
            $initialJobId = $parsed > 0 ? $parsed : null;
        }

        return Inertia::render('Admin/Dispatch/Index', [
            'unassignedPaginator' => $paginator,
            'initialJobId' => $initialJobId,
            'states' => State::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function candidates(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'job_id' => ['required', 'integer', 'min:1'],
            'state_id' => ['nullable', 'integer', 'min:0'],
        ]);

        $job = Job::query()->with('state:id,name')->findOrFail((int) $validated['job_id']);
        $stateFilter = array_key_exists('state_id', $validated) && $validated['state_id'] !== null
            ? (int) $validated['state_id']
            : null;

        return response()->json([
            'candidates' => $this->dispatch->candidatesForJob($job, $stateFilter)->all(),
            'job' => [
                'id' => $job->id,
                'state_id' => $job->state_id,
                'state_name' => $job->state?->name,
            ],
        ]);
    }

    public function assign(Request $request, Job $job): RedirectResponse
    {
        $data = $request->validate([
            'artisan_user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $artisanUser = User::query()->findOrFail((int) $data['artisan_user_id']);
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        $this->dispatch->sendOfferToArtisan($job, $artisanUser, $admin);

        return redirect()->back()->with('success', 'Job offer sent to artisan. They must accept in the app.');
    }

    public function accept(Request $request, Job $job): RedirectResponse
    {
        $data = $request->validate([
            'artisan_user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $artisanUser = User::query()->findOrFail((int) $data['artisan_user_id']);
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        $this->dispatch->acceptForArtisan($job, $artisanUser, $admin);

        return redirect()->back()->with('success', 'Job accepted and assigned to artisan.');
    }
}
