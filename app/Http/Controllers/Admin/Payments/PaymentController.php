<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Payments;

use App\Http\Controllers\Controller;
use App\Models\PayoutRequest;
use App\Enums\PayoutRequestStatus;
use App\Services\Admin\AdminFinanceSummaryService;
use App\Services\Admin\PaymentLedgerService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class PaymentController extends Controller
{
    public function __construct(
        private PaymentLedgerService $ledger,
        private AdminFinanceSummaryService $financeSummary,
    ) {}

    public function index(Request $request): Response
    {
        $filters = $request->only(['type', 'direction', 'search', 'date_from', 'date_to', 'amount_min', 'amount_max']);
        $paginator = $this->ledger->transactions($filters, 25);
        $range = $this->financeSummary->dateRangeFromFilters($filters);
        $summary = $this->financeSummary->summary($range['from'], $range['to']);

        return Inertia::render('Admin/Payments/Index', [
            'transactions' => $paginator->through(fn ($tx) => [
                'id' => $tx->id,
                'wallet_id' => $tx->wallet_id,
                'user_id' => $tx->wallet?->user?->id,
                'type' => $tx->type instanceof \BackedEnum ? $tx->type->value : (string) $tx->type,
                'direction' => $tx->direction,
                'amount_kobo' => $tx->amount_kobo,
                'available_after_kobo' => $tx->available_after_kobo,
                'escrow_after_kobo' => $tx->escrow_after_kobo,
                'reference_type' => $tx->reference_type,
                'reference_id' => $tx->reference_id,
                'user_name' => $tx->wallet?->user?->name,
                'user_phone' => $tx->wallet?->user?->phone,
                'user_email' => $tx->wallet?->user?->email,
                'idempotency_key' => $tx->idempotency_key,
                'metadata' => $tx->metadata,
                'created_at' => $tx->created_at?->toIso8601String(),
            ]),
            'filters' => $filters,
            'summary' => $summary,
            'pending_payouts' => PayoutRequest::query()
                ->whereIn('status', [PayoutRequestStatus::Queued, PayoutRequestStatus::Processing])
                ->count(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $request->only(['type', 'direction', 'search', 'date_from', 'date_to', 'amount_min', 'amount_max']);
        $rows = $this->ledger->exportRows($filters);

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fputcsv($out, ['id', 'type', 'direction', 'amount_kobo', 'user_name', 'user_phone', 'user_email', 'idempotency_key', 'created_at']);
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row['id'],
                    $row['type'],
                    $row['direction'],
                    $row['amount_kobo'],
                    $row['user_name'],
                    $row['user_phone'],
                    $row['user_email'],
                    $row['idempotency_key'],
                    $row['created_at'],
                ]);
            }
            fclose($out);
        }, 'wallet-transactions-'.now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }
}
