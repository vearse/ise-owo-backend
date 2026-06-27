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

        return response()->success($profile->bankAccount);
    }

    public function store(Request $request): JsonResponse
    {
        return $this->save($request, true);
    }

    public function update(Request $request): JsonResponse
    {
        return $this->save($request, $request->boolean('verify', false));
    }

    private function save(Request $request, bool $verify): JsonResponse
    {
        $profile = $request->user()->artisanProfile ?? $request->user()->artisanProfile()->create(['profile_status' => 'incomplete']);
        $data = $request->validate([
            'bank_name' => ['required', 'string', 'max:255'],
            'bank_code' => ['nullable', 'string', 'max:10'],
            'account_number' => ['required', 'string', 'size:10'],
            'account_name' => ['required', 'string', 'max:255'],
        ]);

        $account = $this->bank->save($profile, $data, $verify);

        $action = $request->isMethod('POST') ? 'bank_account.created' : 'bank_account.updated';
        $this->activityLog->log($request->user(), $action, $account, null, $request);

        return response()->success($account);
    }
}
