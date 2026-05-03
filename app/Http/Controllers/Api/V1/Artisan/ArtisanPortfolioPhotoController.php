<?php

namespace App\Http\Controllers\Api\V1\Artisan;

use App\Enums\DirectUploadContext;
use App\Http\Controllers\Controller;
use App\Models\ArtisanPortfolioPhoto;
use App\Services\Artisan\ArtisanPortfolioAssetService;
use App\Services\Media\DirectUploadConfirmationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ArtisanPortfolioPhotoController extends Controller
{
    public function __construct(
        private ArtisanPortfolioAssetService $assets,
        private DirectUploadConfirmationService $directUploads,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');

        return response()->success($this->assets->listPhotos($profile));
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
            'service_category_id' => ['nullable', 'integer', 'exists:service_categories,id'],
            'caption' => ['nullable', 'string', 'max:150'],
        ]);

        $result = $this->directUploads->confirm($request->user(), array_merge($payload, [
            'context' => DirectUploadContext::ArtisanPortfolio->value,
        ]), $request->header('Idempotency-Key'));

        $photo = $result['portfolio_photo'] ?? null;
        if (! $photo instanceof ArtisanPortfolioPhoto) {
            return response()->json(['message' => 'Portfolio photo could not be finalized.'], 500);
        }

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
