<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Payments;

use App\Http\Controllers\Controller;
use App\Models\PayoutRequest;
use App\Services\Payments\AdminPayoutService;
use App\Services\Payments\PayoutRequestService;
use App\Support\PayoutBankSnapshot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class AdminPayoutController extends Controller
{
    public function __construct(
        private PayoutRequestService $payouts,
        private AdminPayoutService $adminPayouts,
    ) {}

    public function index(Request $request): Response
    {
        $status = $request->query('status');

        $query = PayoutRequest::query()
            ->with([
                'artisanProfile.user:id,name,phone',
                'artisanProfile.bankAccounts' => fn ($q) => $q->orderByDesc('is_default')->orderByDesc('id'),
                'wallet.user:id,name,phone',
            ])
            ->orderByDesc('created_at');

        if (is_string($status) && $status !== '') {
            $query->where('status', $status);
        }

        $paginator = $query->paginate(25)->withQueryString();

        return Inertia::render('Admin/Payments/Payouts', [
            'payouts' => $paginator->through(fn (PayoutRequest $p) => [
                'uuid' => $p->uuid,
                'status' => $p->status?->value ?? (string) $p->status,
                'speed' => $p->speed?->value ?? (string) $p->speed,
                'amount_kobo' => $p->amount_kobo,
                'fee_kobo' => $p->fee_kobo,
                'net_kobo' => $p->net_kobo,
                'bank' => PayoutBankSnapshot::forAdmin($p),
                'failure_reason' => $p->failure_reason,
                'requires_review' => (bool) $p->requires_review,
                'idempotency_key' => $p->idempotency_key,
                'admin_actor_id' => $p->admin_actor_id,
                'scheduled_for' => $p->scheduled_for?->toIso8601String(),
                'processed_at' => $p->processed_at?->toIso8601String(),
                'created_at' => $p->created_at?->toIso8601String(),
                'artisan_name' => $p->artisanProfile?->user?->name,
                'artisan_phone' => $p->artisanProfile?->user?->phone,
                'artisan_user_id' => $p->artisanProfile?->user?->id,
            ]),
            'filters' => ['status' => $status],
        ]);
    }

    public function complete(Request $request, string $uuid): RedirectResponse
    {
        $payout = PayoutRequest::query()->where('uuid', $uuid)->firstOrFail();
        $this->adminPayouts->approveAndComplete($payout, $request->user());

        return back()->with('success', 'Payout marked as sent.');
    }

    public function processing(Request $request, string $uuid): RedirectResponse
    {
        $payout = PayoutRequest::query()->where('uuid', $uuid)->firstOrFail();
        $this->adminPayouts->markProcessing($payout, $request->user());

        return back()->with('success', 'Payout marked as processing.');
    }

    public function fail(Request $request, string $uuid): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $payout = PayoutRequest::query()->where('uuid', $uuid)->firstOrFail();
        $this->adminPayouts->markFailed($payout, $request->user(), $validated['reason']);

        return back()->with('success', 'Payout marked as failed and wallet reversed.');
    }
}
