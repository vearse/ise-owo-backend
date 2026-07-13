<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\JobPaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Job;
use App\Models\PaymentReceipt;
use App\Services\Payments\EscrowService;
use App\Services\Jobs\JobBookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JobPaymentController extends Controller
{
    public function __construct(
        private EscrowService $escrow,
        private JobBookingService $bookings,
    ) {}

    public function quote(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('view', $job);

        $serviceAmount = $request->query('service_amount_ngn');
        $amount = $serviceAmount !== null ? (float) $serviceAmount : null;

        return response()->success($this->escrow->quoteForJob($job, $amount));
    }

    public function hold(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('view', $job);

        $validated = $request->validate([
            'agreed_price_ngn' => ['required', 'numeric', 'min:0'],
            'idempotency_key' => ['nullable', 'string', 'max:128'],
        ]);

        $idempotencyKey = (string) ($validated['idempotency_key']
            ?? $request->header('Idempotency-Key')
            ?? 'hold:'.$job->uuid);

        $jobPayment = $this->escrow->reconcileBookingFeeAtHandshake(
            job: $job,
            customer: $request->user(),
            agreedPriceNgn: (float) $validated['agreed_price_ngn'],
            idempotencyKey: $idempotencyKey,
        );

        return response()->success([
            'job_payment_id' => $jobPayment->id,
            'payment_method' => $jobPayment->payment_method?->value,
            'escrow_status' => $jobPayment->escrow_status?->value,
            'deposit_held_kobo' => $jobPayment->deposit_held_kobo,
            'booking_fee_kobo' => $jobPayment->booking_fee_kobo,
        ]);
    }

    public function capture(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('confirmComplete', $job);

        $validated = $request->validate([
            'final_price_ngn' => ['required', 'numeric', 'min:0'],
            'payment_method' => ['required', 'in:wallet,cash'],
            'idempotency_key' => ['nullable', 'string', 'max:128'],
        ]);

        $idempotencyKey = (string) ($validated['idempotency_key']
            ?? $request->header('Idempotency-Key')
            ?? 'capture:'.$job->uuid);

        $method = JobPaymentMethod::from($validated['payment_method']);

        $result = $this->escrow->captureAtCompletion(
            job: $job,
            customer: $request->user(),
            finalPriceNgn: (float) $validated['final_price_ngn'],
            method: $method,
            idempotencyKey: $idempotencyKey,
        );

        $job = $this->bookings->markCompletedByCustomer($job, $request->user());
        $this->escrow->releaseOnJobComplete($job);

        return response()->success([
            'job_uuid' => $job->uuid,
            'receipt_number' => $result['receipt']->receipt_number,
            'escrow_status' => $result['job_payment']->escrow_status?->value,
            'payment_method' => $result['job_payment']->payment_method?->value,
        ]);
    }

    public function retry(Request $request, string $uuid): JsonResponse
    {
        return $this->capture($request, $uuid);
    }

    public function receipt(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('view', $job);

        $receipt = PaymentReceipt::query()
            ->where('job_id', $job->id)
            ->latest('id')
            ->first();

        abort_if(! $receipt, 404, 'Receipt not found.');

        return response()->success([
            'receipt_number' => $receipt->receipt_number,
            'line_items' => $receipt->line_items,
            'total_kobo' => $receipt->total_kobo,
            'payment_method' => $receipt->payment_method,
            'created_at' => $receipt->created_at?->toIso8601String(),
        ]);
    }
}
