<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Wallet\WalletProvisioner;
use App\Services\Wallet\WalletSummaryService;
use App\Services\Wallet\WalletTransactionQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function __construct(
        private WalletProvisioner $provisioner,
        private WalletSummaryService $summary,
        private WalletTransactionQueryService $transactions,
    ) {}

    public function show(Request $request): JsonResponse
    {
        return response()->success($this->summary->summaryForUser($request->user()));
    }

    public function transactions(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['nullable', 'string', 'max:64'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:5', 'max:50'],
        ]);

        $wallet = $this->provisioner->forUser($request->user());
        $paginator = $this->transactions->list(
            $wallet,
            $validated['type'] ?? null,
            (int) ($validated['per_page'] ?? 20),
        );

        $paginator->getCollection()->transform(fn ($row) => $this->transactions->formatRow($row));

        return response()->success($paginator->appends($request->query()));
    }
}
