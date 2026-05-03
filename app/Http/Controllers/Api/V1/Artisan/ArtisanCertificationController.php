<?php

namespace App\Http\Controllers\Api\V1\Artisan;

use App\Enums\DirectUploadContext;
use App\Http\Controllers\Controller;
use App\Models\ArtisanCertification;
use App\Services\Artisan\ArtisanPortfolioAssetService;
use App\Services\Media\DirectUploadConfirmationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ArtisanCertificationController extends Controller
{
    public function __construct(
        private ArtisanPortfolioAssetService $assets,
        private DirectUploadConfirmationService $directUploads,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');

        return response()->success($this->assets->listCertifications($profile));
    }

    public function store(Request $request): JsonResponse
    {
        $request->user()->artisanProfile ?? $request->user()->artisanProfile()->create(['profile_status' => 'incomplete']);

        $payload = $request->validate([
            'public_id' => ['required', 'string', 'max:512'],
            'secure_url' => ['required', 'url', 'max:2048'],
            'bytes' => ['required', 'integer', 'min:1'],
            'resource_type' => ['required', 'string', 'in:image,raw'],
            'format' => ['required', 'string', 'max:64'],
            'title' => ['required', 'string', 'max:255'],
            'service_category_id' => ['nullable', 'integer', 'exists:service_categories,id'],
            'issuing_body' => ['nullable', 'string', 'max:255'],
            'issued_date' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date'],
        ]);

        $result = $this->directUploads->confirm($request->user(), array_merge($payload, [
            'context' => DirectUploadContext::ArtisanCertification->value,
        ]), $request->header('Idempotency-Key'));

        $cert = $result['certification'] ?? null;
        if (! $cert instanceof ArtisanCertification) {
            return response()->json(['message' => 'Certification could not be finalized.'], 500);
        }

        return response()->created($cert);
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

        return response()->success($cert->fresh());
    }
}
