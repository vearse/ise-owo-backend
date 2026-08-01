<?php

namespace App\Http\Controllers\Api\V1\Artisan;

use App\Http\Controllers\Controller;
use App\Models\ArtisanService;
use App\Services\Artisan\ArtisanServiceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ArtisanServicesController extends Controller
{
    public function __construct(
        private ArtisanServiceService $services,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        if (! $profile) {
            return response()->badRequest('No artisan profile.');
        }

        return response()->success($this->services->listForProfile($profile));
    }

    public function vocationalExpectations(Request $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        if (! $profile) {
            return response()->badRequest('No artisan profile.');
        }

        return response()->success($this->services->listForVocational($profile));
    }

    public function store(Request $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile ?? $request->user()->artisanProfile()->create(['profile_status' => 'incomplete']);

        $data = $request->validate([
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'price_type' => ['nullable', 'in:hourly,fixed,negotiable'],
            'price_amount' => ['nullable', 'numeric'],
            'years_experience' => ['nullable', 'integer', 'min:0', 'max:20'],
            'description' => ['nullable', 'string', 'max:5000'],
            'packages' => ['required', 'array', 'min:1', 'max:' . ArtisanServiceService::MAX_PACKAGES_PER_SERVICE],
            'packages.*.name' => ['required', 'string', 'max:160'],
            'packages.*.price' => ['required', 'numeric', 'min:0'],
            'packages.*.label' => ['nullable', 'string', 'max:160'],
            'packages.*.description' => ['nullable', 'string', 'max:5000'],
            'packages.*.estimated_hours' => ['nullable', 'numeric', 'min:0', 'max:999'],
            'packages.*.requires_materials' => ['sometimes', 'boolean'],
        ]);

        $row = $this->services->add($profile, $data);

        return response()->created($row->load(['service', 'serviceCategory', 'packages']));
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $service = $this->resolveService($request, $id);
        $data = $request->validate([
            'price_type' => ['sometimes', 'in:hourly,fixed,negotiable'],
            'price_amount' => ['nullable', 'numeric'],
            'years_experience' => ['sometimes', 'integer', 'min:0', 'max:80'],
            'description' => ['nullable', 'string', 'max:5000'],
            'materials_included' => ['sometimes', 'nullable', 'boolean'],
            'packages' => ['sometimes', 'array', 'min:1', 'max:' . ArtisanServiceService::MAX_PACKAGES_PER_SERVICE],
            'packages.*.name' => ['required_with:packages', 'string', 'max:160'],
            'packages.*.price' => ['required_with:packages', 'numeric', 'min:0'],
            'packages.*.label' => ['nullable', 'string', 'max:160'],
            'packages.*.description' => ['nullable', 'string', 'max:5000'],
            'packages.*.estimated_hours' => ['nullable', 'numeric', 'min:0', 'max:999'],
            'packages.*.requires_materials' => ['sometimes', 'boolean'],
        ]);

        return response()->success(
            $this->services->update($service, $data)->load(['service', 'serviceCategory', 'packages']),
            'Updated.',
        );
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $service = $this->resolveService($request, $id);
        $this->services->delete($service);

        return response()->success(null, 'Removed.');
    }

    public function pause(Request $request, int $id): JsonResponse
    {
        $service = $this->resolveService($request, $id);
        $this->services->pause($service);

        return response()->success(null, 'Paused.');
    }

    public function activate(Request $request, int $id): JsonResponse
    {
        $service = $this->resolveService($request, $id);
        $this->services->activate($service);

        return response()->success(null, 'Activated.');
    }

    public function preferred(Request $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        if (! $profile) {
            return response()->badRequest('No artisan profile.');
        }
        $data = $request->validate([
            'service_id' => ['required', 'integer', 'exists:services,id'],
        ]);
        $this->services->setPreferred($profile, (int) $data['service_id']);

        return response()->success(null, 'Preferred service updated.');
    }

    private function resolveService(Request $request, int $id): ArtisanService
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');

        return ArtisanService::query()->where('artisan_profile_id', $profile->id)->findOrFail($id);
    }
}
