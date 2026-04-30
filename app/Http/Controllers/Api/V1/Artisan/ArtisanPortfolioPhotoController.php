<?php

namespace App\Http\Controllers\Api\V1\Artisan;

use App\Http\Controllers\Controller;
use App\Models\ArtisanPortfolioPhoto;
use App\Services\Artisan\ArtisanPortfolioAssetService;
use App\Services\Artisan\CloudinaryUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ArtisanPortfolioPhotoController extends Controller
{
    public function __construct(
        private ArtisanPortfolioAssetService $assets,
        private CloudinaryUploadService $cloudinary,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');

        return response()->success($this->assets->listPhotos($profile));
    }

    public function store(Request $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile ?? $request->user()->artisanProfile()->create(['profile_status' => 'incomplete']);
        $data = $request->validate([
            'file' => ['required', 'file', 'max:8192'],
            'service_category_id' => ['nullable', 'integer', 'exists:service_categories,id'],
            'caption' => ['nullable', 'string', 'max:150'],
        ]);

        $upload = $this->cloudinary->uploadCertification($request->file('file'));
        $photo = $this->assets->addPhoto(
            $profile,
            $upload['url'],
            $data['service_category_id'] ?? null,
            $data['caption'] ?? null
        );

        return response()->created($photo);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');
        $this->assets->deletePhoto($profile, $id);

        return response()->success(null, 'Deleted.');
    }

    public function caption(Request $request, int $id): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');
        $data = $request->validate([
            'caption' => ['nullable', 'string', 'max:150'],
        ]);
        $photo = ArtisanPortfolioPhoto::query()->where('artisan_profile_id', $profile->id)->findOrFail($id);

        return response()->success($this->assets->updatePhotoCaption($photo, $data['caption'] ?? null));
    }
}
