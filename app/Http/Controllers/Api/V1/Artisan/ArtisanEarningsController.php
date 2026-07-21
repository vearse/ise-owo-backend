<?php

namespace App\Http\Controllers\Api\V1\Artisan;

use App\Http\Controllers\Controller;
use App\Services\Artisan\ArtisanEarningsBreakdownService;
use App\Services\Artisan\ArtisanEarningsLedgerService;
use App\Services\Artisan\ArtisanEarningsSummaryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ArtisanEarningsController extends Controller
{
    public function __construct(
        private ArtisanEarningsSummaryService $earnings,
        private ArtisanEarningsLedgerService $ledger,
        private ArtisanEarningsBreakdownService $breakdown,
    ) {}

    public function summary(Request $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');

        return response()->success(array_merge(
            $this->earnings->monthlySummary($profile),
            $this->breakdown->aggregates($profile),
        ));
    }

    public function recent(Request $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');

        $validated = $request->validate([
            'limit' => ['sometimes', 'integer', 'min:1', 'max:20'],
        ]);

        $limit = (int) ($validated['limit'] ?? 10);

        return response()->success($this->ledger->recent($profile, $limit));
    }

    public function history(Request $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');

        $validated = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:5', 'max:50'],
        ]);

        $perPage = (int) ($validated['per_page'] ?? 15);

        return response()->success(
            $this->ledger->history($profile, $perPage)->appends($request->query())
        );
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');

        $row = $this->breakdown->findForProfile($profile, $id);
        abort_if(! $row, 404);

        return response()->success($row);
    }
}
