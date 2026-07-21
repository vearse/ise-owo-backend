<?php

namespace App\Http\Controllers\Api\V1\Artisan;

use App\Enums\PayoutSpeed;
use App\Http\Controllers\Controller;
use App\Services\Payments\PayoutRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ArtisanPayoutController extends Controller
{
    public function __construct(
        private PayoutRequestService $payouts,
    ) {}

    public function request(Request $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');

        $validated = $request->validate([
            'amount_kobo' => ['required', 'integer', 'min:'.(int) config('payments.payout_min_kobo', 100000)],
            'speed' => ['sometimes', 'string', Rule::in(['instant', 'standard'])],
            'idempotency_key' => ['nullable', 'string', 'max:128'],
            'bank_account_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ]);

        $speed = PayoutSpeed::from($validated['speed'] ?? 'instant');
        $idempotencyKey = (string) ($validated['idempotency_key']
            ?? $request->header('Idempotency-Key')
            ?? 'payout:'.now()->timestamp);

        $result = $this->payouts->request(
            user: $request->user(),
            profile: $profile,
            amountKobo: (int) $validated['amount_kobo'],
            speed: $speed,
            idempotencyKey: $idempotencyKey,
            bankAccountId: isset($validated['bank_account_id']) ? (int) $validated['bank_account_id'] : null,
        );

        return response()->success($result, 'Withdrawal queued', 202);
    }

    public function index(Request $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');

        $validated = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:5', 'max:50'],
        ]);

        $perPage = (int) ($validated['per_page'] ?? 15);
        $paginator = $this->payouts->listForProfile($profile, $perPage);

        return response()->success(
            $paginator->through(fn ($row) => $this->payouts->formatPayout($row))->appends($request->query())
        );
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');

        $payout = $this->payouts->findForProfile($profile, $uuid);
        abort_if(! $payout, 404);

        return response()->success($this->payouts->formatPayout($payout));
    }

    public function retry(Request $request, string $uuid): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');

        $payout = $this->payouts->findForProfile($profile, $uuid);
        if (! $payout) {
            throw ValidationException::withMessages(['payout' => ['Payout not found.']]);
        }

        $result = $this->payouts->retry($request->user(), $profile, $payout);

        return response()->success($result, 'Withdrawal re-queued', 202);
    }
}
