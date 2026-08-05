<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Support;

use App\Enums\AccountDeletionRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\AccountDeletionRequest;
use App\Models\Admin;
use App\Services\AccountDeletion\AccountDeletionRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

final class PanelAccountDeletionRequestController extends Controller
{
    public function __construct(
        private AccountDeletionRequestService $deletions,
    ) {}

    public function index(Request $request): Response
    {
        $perPage = min(max((int) $request->input('per_page', 25), 1), 75);
        $status = $request->string('status')->toString() ?: null;

        $paginator = $this->deletions->paginate($perPage, $status);

        $rows = $paginator->through(static function (AccountDeletionRequest $row): array {
            return [
                'id' => $row->id,
                'phone' => $row->phone,
                'email' => $row->email,
                'reason' => $row->reason instanceof \App\Enums\AccountDeletionReason
                    ? $row->reason->value
                    : (string) $row->reason,
                'reason_label' => $row->reason instanceof \App\Enums\AccountDeletionReason
                    ? $row->reason->label()
                    : (string) $row->reason,
                'status' => $row->status instanceof AccountDeletionRequestStatus
                    ? $row->status->value
                    : (string) $row->status,
                'scheduled_deletion_at' => optional($row->scheduled_deletion_at)->toIso8601String(),
                'created_at' => optional($row->created_at)->toIso8601String(),
                'user' => $row->user
                    ? [
                        'id' => $row->user->id,
                        'name' => $row->user->name,
                        'phone' => $row->user->phone,
                    ]
                    : null,
            ];
        });

        return Inertia::render('Admin/Support/DeletionRequests/Index', [
            'requestsPaginator' => $rows,
            'filters' => ['status' => $status ?? '', 'per_page' => $perPage],
        ]);
    }

    public function show(int $id): Response
    {
        $request = AccountDeletionRequest::query()
            ->with(['user' => fn ($q) => $q->withTrashed(), 'processedByAdmin:id,name,email'])
            ->findOrFail($id);

        return Inertia::render('Admin/Support/DeletionRequests/Show', [
            'deletionRequest' => [
                'id' => $request->id,
                'phone' => $request->phone,
                'email' => $request->email,
                'reason' => $request->reason instanceof \App\Enums\AccountDeletionReason
                    ? $request->reason->value
                    : (string) $request->reason,
                'reason_label' => $request->reason instanceof \App\Enums\AccountDeletionReason
                    ? $request->reason->label()
                    : (string) $request->reason,
                'comments' => $request->comments,
                'status' => $request->status instanceof AccountDeletionRequestStatus
                    ? $request->status->value
                    : (string) $request->status,
                'scheduled_deletion_at' => optional($request->scheduled_deletion_at)->toIso8601String(),
                'ip_address' => $request->ip_address,
                'created_at' => optional($request->created_at)->toIso8601String(),
                'processed_at' => optional($request->processed_at)->toIso8601String(),
                'user' => $request->user
                    ? [
                        'id' => $request->user->id,
                        'name' => $request->user->name,
                        'phone' => $request->user->phone,
                        'email' => $request->user->email,
                        'is_deleted' => $request->user->trashed(),
                        'user_type' => $request->user->user_type?->value,
                    ]
                    : null,
                'processed_by' => $request->processedByAdmin
                    ? [
                        'id' => $request->processedByAdmin->id,
                        'name' => $request->processedByAdmin->name,
                    ]
                    : null,
                'cancellation_reason' => $request->cancellation_reason instanceof \App\Enums\AccountDeletionCancellationReason
                    ? $request->cancellation_reason->value
                    : ($request->cancellation_reason !== null ? (string) $request->cancellation_reason : null),
                'cancellation_reason_label' => $request->cancellation_reason instanceof \App\Enums\AccountDeletionCancellationReason
                    ? $request->cancellation_reason->label()
                    : null,
            ],
            'canProcess' => $request->status === AccountDeletionRequestStatus::Pending,
        ]);
    }

    public function process(int $id): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        $request = AccountDeletionRequest::query()->findOrFail($id);
        $this->deletions->process($request, $admin);

        return redirect()
            ->route('admin.support.deletion-requests.show', $id)
            ->with('success', 'Account deleted and request marked as processed.');
    }

    public function cancel(int $id): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        $request = AccountDeletionRequest::query()->findOrFail($id);
        $this->deletions->cancel($request, $admin);

        return redirect()
            ->route('admin.support.deletion-requests.show', $id)
            ->with('success', 'Deletion request cancelled.');
    }
}
