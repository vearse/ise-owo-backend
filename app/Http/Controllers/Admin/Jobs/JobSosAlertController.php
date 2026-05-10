<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Jobs;

use App\Http\Controllers\Controller;
use App\Models\Job;
use App\Models\JobSosAlert;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class JobSosAlertController extends Controller
{
    public function update(Request $request, Job $job, string $alertUuid): RedirectResponse
    {
        $alert = JobSosAlert::query()
            ->where('uuid', $alertUuid)
            ->where('job_id', $job->id)
            ->firstOrFail();

        $data = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:5000'],
            'acknowledge' => ['sometimes', 'boolean'],
        ]);

        $admin = $request->user();
        if (array_key_exists('admin_notes', $data)) {
            $alert->admin_notes = $data['admin_notes'];
        }
        if (! empty($data['acknowledge'])) {
            $alert->acknowledged_at = now();
            if ($admin !== null) {
                $alert->acknowledged_by_admin_id = $admin->id;
            }
        }
        $alert->save();

        return redirect()->back()->with('flash', ['type' => 'success', 'message' => 'SOS record updated.']);
    }
}
