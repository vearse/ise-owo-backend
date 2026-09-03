<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Artisans;

use App\Http\Controllers\Controller;
use App\Models\ArtisanGuarantor;
use App\Services\Admin\GuarantorVerificationService;
use App\Services\Audit\AuditLogQueryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

final class GuarantorVerificationController extends Controller
{
    public function __construct(
        private GuarantorVerificationService $guarantors,
        private AuditLogQueryService $auditLogs,
    ) {}

    public function index(Request $request): Response
    {
        $filters = [
            'status' => $request->input('status', 'pending_review'),
            'guarantor_type' => $request->input('guarantor_type'),
            'artisan' => $request->input('artisan'),
            'search' => $request->input('search'),
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
            'per_page' => (int) $request->input('per_page', 25),
        ];

        $paginator = $this->guarantors->queue($filters)->through(
            fn (ArtisanGuarantor $g) => $this->guarantors->toQueueRow($g),
        );

        $detailId = (int) $request->input('detail', 0);
        $selected = null;
        $audit = [];
        if ($detailId > 0) {
            $guarantor = ArtisanGuarantor::query()->whereNull('replaced_by_id')->find($detailId);
            if ($guarantor) {
                $selected = $this->guarantors->toDetail($guarantor);
                $audit = $this->auditLogs->formatForAdminUi(
                    $this->auditLogs->forAuditable($guarantor)->with(['actor', 'auditable'])->latest('created_at')->limit(50)->get()
                );
            }
        } elseif ($paginator->count() > 0) {
            $first = $paginator->items()[0] ?? null;
            if (is_array($first) && isset($first['id'])) {
                $guarantor = ArtisanGuarantor::query()->find((int) $first['id']);
                if ($guarantor) {
                    $selected = $this->guarantors->toDetail($guarantor);
                    $audit = $this->auditLogs->formatForAdminUi(
                        $this->auditLogs->forAuditable($guarantor)->with(['actor', 'auditable'])->latest('created_at')->limit(50)->get()
                    );
                }
            }
        }

        return Inertia::render('Admin/Artisans/GuarantorVerification', [
            'guarantorsPaginator' => $paginator,
            'selected' => $selected,
            'auditLogs' => $audit,
            'filters' => $filters,
            'typeOptions' => $this->guarantors->typeOptions(),
            'statusOptions' => [
                ['value' => 'pending_review', 'label' => 'Pending review'],
                ['value' => 'awaiting_guarantor', 'label' => 'Awaiting guarantor'],
                ['value' => 'approved', 'label' => 'Approved'],
                ['value' => 'rejected', 'label' => 'Rejected'],
                ['value' => 'correction_requested', 'label' => 'Correction requested'],
                ['value' => 'action_required', 'label' => 'Action required'],
                ['value' => 'all', 'label' => 'All'],
            ],
        ]);
    }

    public function approve(ArtisanGuarantor $guarantor): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();
        abort_if($admin === null, 403);

        $this->guarantors->approve($guarantor, $admin);

        return back()->with('success', 'Guarantor approved.');
    }

    public function reject(Request $request, ArtisanGuarantor $guarantor): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();
        abort_if($admin === null, 403);

        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:2000'],
        ]);

        $this->guarantors->reject($guarantor, $admin, (string) $data['rejection_reason']);

        return back()->with('success', 'Guarantor rejected.');
    }

    public function requestCorrection(Request $request, ArtisanGuarantor $guarantor): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();
        abort_if($admin === null, 403);

        $data = $request->validate([
            'admin_review_note' => ['required', 'string', 'max:500'],
        ]);

        $this->guarantors->requestCorrection($guarantor, $admin, (string) $data['admin_review_note']);

        return back()->with('success', 'Correction requested.');
    }
}
