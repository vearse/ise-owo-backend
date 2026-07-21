<?php

namespace App\Http\Controllers\Api\V1\Artisan;

use App\Http\Controllers\Controller;
use App\Models\ArtisanCertification;
use App\Services\Artisan\ArtisanCertificationBatchService;
use App\Services\Artisan\ArtisanPortfolioAssetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ArtisanCertificationController extends Controller
{
    public function __construct(
        private ArtisanPortfolioAssetService $assets,
        private ArtisanCertificationBatchService $batch,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');

        return response()->success($this->assets->listCertifications($profile));
    }

    public function store(Request $request): JsonResponse
    {
        $cert = $this->batch->store($request->user(), $request->all());

        return response()->created($cert);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');

        $payload = $request->validate([
            'title' => ['sometimes', 'string', 'min:5', 'max:255'],
            'issuing_body' => ['sometimes', 'string', 'min:5', 'max:255'],
            'issued_date' => ['sometimes', 'date'],
        ]);

        $cert = $this->assets->updateCertificationMetadata($profile, $id, $payload);

        return response()->success($cert);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');
        $this->assets->deleteCertification($profile, $id);

        return response()->success(null, 'Deleted.');
    }

    public function toggleVisibility(Request $request, int $id): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');
        $cert = ArtisanCertification::query()->where('artisan_profile_id', $profile->id)->findOrFail($id);
        $this->assets->toggleCertVisibility($cert);

        return response()->success($cert->fresh(['serviceCategory', 'artisanService.service', 'files']));
    }
}
