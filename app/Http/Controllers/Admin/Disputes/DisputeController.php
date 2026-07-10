<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Disputes;

use App\Enums\JobDisputeNoteVisibility;
use App\Enums\JobDisputeStatus;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\JobDispute;
use App\Services\Payments\DisputeResolutionService;
use App\Services\Jobs\JobDisputeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class DisputeController extends Controller
{
    public function __construct(
        private JobDisputeService $disputes,
        private DisputeResolutionService $resolution,
    ) {}

    public function index(Request $request): Response
    {
        $perPage = min(max((int) $request->query('per_page', 25), 1), 80);
        $status = JobDisputeStatus::tryFrom(strtolower((string) $request->query('status', '')));

        $query = JobDispute::query()
            ->with(['job:id,uuid,title,status'])
            ->orderByDesc('id');

        if ($status instanceof JobDisputeStatus) {
            $query->where('status', $status);
        }

        return Inertia::render('Admin/Disputes/Index', [
            'disputesPaginator' => $query->paginate($perPage)->withQueryString(),
            'filters' => [
                'status' => $status?->value ?? (string) $request->query('status', ''),
                'per_page' => $perPage,
            ],
            'statusLabels' => collect(JobDisputeStatus::cases())->mapWithKeys(fn (JobDisputeStatus $case) => [
                $case->value => ucfirst(str_replace('_', ' ', $case->value)),
            ])->all(),
        ]);
    }

    public function show(string $uuid): Response
    {
        $dispute = JobDispute::query()->where('uuid', $uuid)->firstOrFail();
        $dispute->load([
            'notes' => fn ($q) => $q
                ->with(['authorAdmin:id,name', 'authorUser:id,name'])
                ->orderByDesc('created_at'),
            'raisedBy:id,name',
            'job:id,uuid,title,status',
            'assignedAdmin:id,name',
        ]);

        return Inertia::render('Admin/Disputes/Show', [
            'dispute' => $dispute,
            'visibilityOptions' => [
                JobDisputeNoteVisibility::Internal->value => 'Internal (staff only)',
                JobDisputeNoteVisibility::Parties->value => 'Visible to parties',
            ],
            'statusOptions' => collect(JobDisputeStatus::cases())
                ->reject(fn (JobDisputeStatus $case) => $case === JobDisputeStatus::Resolved)
                ->mapWithKeys(fn (JobDisputeStatus $case) => [
                    $case->value => ucfirst(str_replace('_', ' ', $case->value)),
                ])
                ->all(),
        ]);
    }

    public function update(Request $request, string $uuid): RedirectResponse
    {
        $dispute = JobDispute::query()->where('uuid', $uuid)->firstOrFail();

        $data = $request->validate([
            'assigned_admin_id' => ['sometimes', 'nullable', 'integer', 'exists:admins,id'],
            'status' => ['sometimes', 'nullable', Rule::enum(JobDisputeStatus::class)],
        ]);

        if (array_key_exists('assigned_admin_id', $data)) {
            $adminId = $data['assigned_admin_id'];

            $this->disputes->assignStaff(
                $dispute,
                $adminId === null ? null : (int) $adminId,
                $dispute->assigned_user_id
            );

            $dispute->refresh();
        }

        $statusEnum = $data['status'] ?? null;
        if ($statusEnum instanceof JobDisputeStatus && $statusEnum !== JobDisputeStatus::Resolved) {
            $current = $dispute->status instanceof JobDisputeStatus ? $dispute->status : null;

            if ($current !== null && $current !== $statusEnum) {
                $this->disputes->transitionDispute($dispute, $statusEnum);
                $dispute->refresh();
            }
        }

        return redirect()->back()->with('success', 'Dispute updated.');
    }

    public function resolve(Request $request, string $uuid): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = $request->user('admin');

        $dispute = JobDispute::query()->where('uuid', $uuid)->firstOrFail();

        $data = $request->validate([
            'resolution_summary' => ['required', 'string', 'max:10000'],
            'financial_outcome' => ['nullable', 'string', 'in:full_refund_customer,release_to_artisan,split,no_action'],
            'customer_percent' => ['nullable', 'integer', 'min:0', 'max:100'],
            'artisan_percent' => ['nullable', 'integer', 'min:0', 'max:100'],
            'apply_dispute_fee' => ['nullable', 'boolean'],
        ]);

        $job = $dispute->job()->firstOrFail();

        $outcome = $data['financial_outcome'] ?? 'no_action';
        if ($outcome !== 'no_action') {
            $this->resolution->resolve(
                dispute: $dispute,
                admin: $admin,
                outcome: $outcome,
                customerPercent: (int) ($data['customer_percent'] ?? 0),
                artisanPercent: (int) ($data['artisan_percent'] ?? 0),
                applyDisputeFee: (bool) ($data['apply_dispute_fee'] ?? false),
            );
        }

        $this->disputes->resolve($dispute, $job, $data['resolution_summary'], $admin, null);

        return redirect()->back()->with('success', 'Dispute resolved.');
    }

    public function storeNote(Request $request, string $uuid): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = $request->user('admin');

        $dispute = JobDispute::query()->where('uuid', $uuid)->firstOrFail();

        $data = $request->validate([
            'body' => ['required', 'string', 'max:20000'],
            'visibility' => ['required', Rule::enum(JobDisputeNoteVisibility::class)],
        ]);

        /** @var JobDisputeNoteVisibility $vis */
        $vis = $data['visibility'];

        $this->disputes->addNote($dispute, $data['body'], $vis, $admin, null);

        return redirect()->back()->with('success', 'Note added.');
    }
}
