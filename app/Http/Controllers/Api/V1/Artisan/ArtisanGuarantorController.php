<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Artisan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Artisan\StoreArtisanGuarantorRequest;
use App\Http\Requests\Api\V1\Artisan\UpdateArtisanGuarantorRequest;
use App\Services\Artisan\ArtisanGuarantorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ArtisanGuarantorController extends Controller
{
    public function __construct(
        private ArtisanGuarantorService $guarantors,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');

        return response()->success($this->guarantors->listForArtisan($profile));
    }

    public function store(StoreArtisanGuarantorRequest $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');

        $guarantor = $this->guarantors->create($profile, $request->validated(), $request->user());

        return response()->created([
            'guarantor' => $this->guarantors->toArtisanArray($guarantor),
            'summary' => $this->guarantors->summaryFor($profile),
        ]);
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');

        $guarantor = $this->guarantors->findOwned($profile, $uuid);

        return response()->success([
            'guarantor' => $this->guarantors->toArtisanArray($guarantor),
            'summary' => $this->guarantors->summaryFor($profile),
        ]);
    }

    public function update(UpdateArtisanGuarantorRequest $request, string $uuid): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');

        $guarantor = $this->guarantors->findOwned($profile, $uuid);
        $guarantor = $this->guarantors->update($profile, $guarantor, $request->validated(), $request->user());

        return response()->success([
            'guarantor' => $this->guarantors->toArtisanArray($guarantor),
            'summary' => $this->guarantors->summaryFor($profile),
        ]);
    }

    public function destroy(Request $request, string $uuid): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');

        $guarantor = $this->guarantors->findOwned($profile, $uuid);
        $this->guarantors->delete($profile, $guarantor, $request->user());

        return response()->success([
            'summary' => $this->guarantors->summaryFor($profile),
        ], 'Guarantor removed.');
    }

    public function replace(StoreArtisanGuarantorRequest $request, string $uuid): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');

        $guarantor = $this->guarantors->findOwned($profile, $uuid);
        $replacement = $this->guarantors->replace($profile, $guarantor, $request->validated(), $request->user());

        return response()->success([
            'guarantor' => $this->guarantors->toArtisanArray($replacement),
            'summary' => $this->guarantors->summaryFor($profile),
        ]);
    }

    public function resend(Request $request, string $uuid): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');

        $guarantor = $this->guarantors->findOwned($profile, $uuid);
        $guarantor = $this->guarantors->resendConfirm($profile, $guarantor);

        return response()->success([
            'guarantor' => $this->guarantors->toArtisanArray($guarantor),
        ], 'Confirmation request resent.');
    }
}
