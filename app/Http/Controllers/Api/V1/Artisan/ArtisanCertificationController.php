<?php

namespace App\Http\Controllers\Api\V1\Artisan;

use App\Http\Controllers\Controller;
use App\Models\ArtisanCertification;
use App\Services\Artisan\ArtisanPortfolioAssetService;
use App\Services\Artisan\CloudinaryUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ArtisanCertificationController extends Controller
{
    public function __construct(
        private ArtisanPortfolioAssetService $assets,
        private CloudinaryUploadService $cloudinary,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');

        return response()->success($this->assets->listCertifications($profile));
    }

    public function store(Request $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile ?? $request->user()->artisanProfile()->create(['profile_status' => 'incomplete']);
        $data = $request->validate([
            'file' => ['required', 'file', 'max:5120'],
            'title' => ['required', 'string', 'max:255'],
            'service_category_id' => ['nullable', 'integer', 'exists:service_categories,id'],
            'issuing_body' => ['nullable', 'string', 'max:255'],
            'issued_date' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date'],
        ]);

        $upload = $this->cloudinary->uploadCertification($request->file('file'));
        $mime = $request->file('file')->getMimeType() ?? '';
        $fileType = str_contains($mime, 'pdf') ? 'pdf' : 'png';

        $cert = $this->assets->addCertification($profile, $upload['url'], $fileType, [
            'title' => $data['title'],
            'service_category_id' => $data['service_category_id'] ?? null,
            'issuing_body' => $data['issuing_body'] ?? null,
            'issued_date' => $data['issued_date'] ?? null,
            'expiry_date' => $data['expiry_date'] ?? null,
        ]);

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
