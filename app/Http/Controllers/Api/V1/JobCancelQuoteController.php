<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CancellationParty;
use App\Http\Controllers\Controller;
use App\Models\Job;
use App\Models\RefundRecord;
use App\Services\Jobs\JobCancellationOrchestrator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JobCancelQuoteController extends Controller
{
    public function __construct(private JobCancellationOrchestrator $cancellations) {}

    public function quote(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('cancel', $job);

        $party = $request->user()->id === $job->customer_id
            ? CancellationParty::Customer
            : CancellationParty::Artisan;

        $quote = $this->cancellations->quote($job, $party);

        return response()->success($quote->toArray());
    }

    public function refundStatus(Request $request, string $uuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('view', $job);

        $record = RefundRecord::query()
            ->where('job_id', $job->id)
            ->orderByDesc('id')
            ->first();

        if (! $record) {
            return response()->success(null, 'No refund record for this job.');
        }

        return response()->success([
            'status' => $record->status->value,
            'rule_applied' => $record->rule_applied,
            'amounts' => $record->amounts,
            'completed_at' => $record->completed_at?->toIso8601String(),
        ]);
    }
}
