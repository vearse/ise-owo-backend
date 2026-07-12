<?php

namespace App\Http\Controllers\Api\V1\Artisan;

use App\Http\Controllers\Controller;
use App\Services\Artisan\ArtisanBankAccountService;
use App\Services\Audit\UserActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ArtisanBankAccountController extends Controller
{
    public function __construct(
        private ArtisanBankAccountService $bank,
        private UserActivityLogger $activityLog,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');

        $account = $this->bank->defaultForProfile($profile);

        return response()->success($account ? $this->bank->formatAccount($account) : null);
    }

    public function index(Request $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');

        $accounts = $this->bank->listForProfile($profile)
            ->map(fn ($row) => $this->bank->formatAccount($row))
            ->values()
            ->all();

        return response()->success($accounts);
    }

    public function store(Request $request): JsonResponse
    {
        return $this->save($request, true, 'create');
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');

        $account = $this->bank->findForProfile($profile, $id);
        abort_if(! $account, 404);

        $data = $request->validate([
            'label' => ['nullable', 'string', 'max:100'],
            'bank_name' => ['sometimes', 'string', 'max:255'],
            'bank_code' => ['nullable', 'string', 'max:10'],
            'account_number' => ['sometimes', 'string', 'size:10'],
            'account_name' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        $verify = $request->boolean('verify', true);
        $account = $this->bank->update($account, $data, $verify);

        $this->activityLog->log($request->user(), 'bank_account.updated', $account, null, $request);

        return response()->success($this->bank->formatAccount($account));
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');

        $account = $this->bank->findForProfile($profile, $id);
        abort_if(! $account, 404);

        $this->bank->delete($account);
        $this->activityLog->log($request->user(), 'bank_account.deleted', $account, null, $request);

        return response()->success(null, 'Bank account removed.');
    }

    public function setDefault(Request $request, int $id): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');

        $account = $this->bank->findForProfile($profile, $id);
        abort_if(! $account, 404);

        $account = $this->bank->setDefault($profile, $account);
        $this->activityLog->log($request->user(), 'bank_account.default_set', $account, null, $request);

        return response()->success($this->bank->formatAccount($account));
    }

    public function resolve(Request $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');

        $data = $request->validate([
            'account_number' => ['required', 'string', 'size:10'],
            'bank_code' => ['required', 'string', 'max:10'],
        ]);

        return response()->success(
            $this->bank->resolveAccountName($data['account_number'], $data['bank_code']),
        );
    }

    /** Legacy single-account create. */
    public function legacyStore(Request $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile ?? $request->user()->artisanProfile()->create(['profile_status' => 'incomplete']);
        $data = $request->validate([
            'bank_name' => ['required', 'string', 'max:255'],
            'bank_code' => ['nullable', 'string', 'max:10'],
            'account_number' => ['required', 'string', 'size:10'],
            'account_name' => ['nullable', 'string', 'max:255'],
        ]);

        $account = $this->bank->save($profile, $data, true);
        $this->activityLog->log($request->user(), 'bank_account.created', $account, null, $request);

        return response()->success($this->bank->formatAccount($account));
    }

    /** Legacy single-account update. */
    public function legacyUpdate(Request $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile ?? $request->user()->artisanProfile()->create(['profile_status' => 'incomplete']);
        $data = $request->validate([
            'bank_name' => ['required', 'string', 'max:255'],
            'bank_code' => ['nullable', 'string', 'max:10'],
            'account_number' => ['required', 'string', 'size:10'],
            'account_name' => ['nullable', 'string', 'max:255'],
        ]);

        $account = $this->bank->save($profile, $data, $request->boolean('verify', false));
        $this->activityLog->log($request->user(), 'bank_account.updated', $account, null, $request);

        return response()->success($this->bank->formatAccount($account));
    }

    private function save(Request $request, bool $verifyDefault, string $mode): JsonResponse
    {
        $profile = $request->user()->artisanProfile ?? $request->user()->artisanProfile()->create(['profile_status' => 'incomplete']);
        $data = $request->validate([
            'label' => ['nullable', 'string', 'max:100'],
            'bank_name' => ['required', 'string', 'max:255'],
            'bank_code' => ['nullable', 'string', 'max:10'],
            'account_number' => ['required', 'string', 'size:10'],
            'account_name' => ['nullable', 'string', 'max:255'],
        ]);

        $verify = $request->boolean('verify', $verifyDefault);
        $account = $this->bank->create($profile, $data, $verify);

        $action = $mode === 'legacy_create' ? 'bank_account.created' : 'bank_account.created';
        $this->activityLog->log($request->user(), $action, $account, null, $request);

        return response()->success($this->bank->formatAccount($account));
    }
}
