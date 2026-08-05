<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\AccountDeletionCancellationReason;
use App\Enums\AccountDeletionReason;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CancelAuthenticatedAccountDeletionRequest;
use App\Http\Requests\Api\V1\StoreAuthenticatedAccountDeletionRequest;
use App\Services\AccountDeletion\AccountDeletionRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AccountDeletionController extends Controller
{
    public function __construct(
        private AccountDeletionRequestService $deletions,
    ) {}

    public function reasons(): JsonResponse
    {
        $userCancellationReasons = [
            AccountDeletionCancellationReason::ChangedMind,
            AccountDeletionCancellationReason::StillNeedAccount,
            AccountDeletionCancellationReason::SubmittedByMistake,
            AccountDeletionCancellationReason::Other,
        ];

        return response()->success([
            'reasons' => array_map(
                static fn (AccountDeletionReason $reason): array => [
                    'value' => $reason->value,
                    'label' => $reason->label(),
                ],
                AccountDeletionReason::cases(),
            ),
            'cancellation_reasons' => array_map(
                static fn (AccountDeletionCancellationReason $reason): array => [
                    'value' => $reason->value,
                    'label' => $reason->label(),
                ],
                $userCancellationReasons,
            ),
            'processing_days' => AccountDeletionRequestService::PROCESSING_DAYS,
        ]);
    }

    public function status(Request $request): JsonResponse
    {
        return response()->success($this->deletions->statusPayloadForUser($request->user()));
    }

    public function store(StoreAuthenticatedAccountDeletionRequest $request): JsonResponse
    {
        $this->deletions->submitForUser(
            $request->user(),
            $request->safe()->only(['reason', 'comments']),
            (string) $request->ip(),
        );

        $payload = $this->deletions->statusPayloadForUser($request->user());

        return response()->success(
            $payload,
            'Your request has been received. Your account will be deleted within '.AccountDeletionRequestService::PROCESSING_DAYS.' days.',
        );
    }

    public function cancel(CancelAuthenticatedAccountDeletionRequest $request): JsonResponse
    {
        $this->deletions->cancelForUser(
            $request->user(),
            AccountDeletionCancellationReason::from($request->validated('cancellation_reason')),
        );

        return response()->success(
            $this->deletions->statusPayloadForUser($request->user()),
            'Your deletion request has been cancelled.',
        );
    }
}
