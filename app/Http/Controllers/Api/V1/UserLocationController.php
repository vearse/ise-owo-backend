<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\UserLocation;
use App\Services\User\UserLocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserLocationController extends Controller
{
    public function __construct(
        private UserLocationService $locations,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $rows = UserLocation::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();

        return response()->success($rows);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:100'],
            'country_id' => ['required', 'integer', 'exists:countries,id'],
            'state_id' => ['required', 'integer', 'exists:states,id'],
            'lga_id' => ['required', 'integer', 'exists:lgas,id'],
            'area' => ['nullable', 'string', 'max:191'],
            'street_address' => ['required', 'string', 'max:2000'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'place_id' => ['nullable', 'string', 'max:255'],
            'map_provider' => ['nullable', 'string', 'max:32'],
            'location_accuracy_meters' => ['nullable', 'integer', 'min:0', 'max:50000'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        $location = $this->locations->create($request->user(), $data);

        return response()->success($location, 'Location saved', 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $location = UserLocation::query()->where('user_id', $request->user()->id)->findOrFail($id);

        $data = $request->validate([
            'label' => ['sometimes', 'string', 'max:100'],
            'country_id' => ['sometimes', 'integer', 'exists:countries,id'],
            'state_id' => ['sometimes', 'integer', 'exists:states,id'],
            'lga_id' => ['sometimes', 'integer', 'exists:lgas,id'],
            'area' => ['sometimes', 'nullable', 'string', 'max:191'],
            'street_address' => ['sometimes', 'string', 'max:2000'],
            'latitude' => ['sometimes', 'nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['sometimes', 'nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'place_id' => ['sometimes', 'nullable', 'string', 'max:255'],
            'map_provider' => ['sometimes', 'nullable', 'string', 'max:32'],
            'location_accuracy_meters' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:50000'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        $location = $this->locations->update($location, $data);

        return response()->success($location, 'Location updated');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $location = UserLocation::query()->where('user_id', $request->user()->id)->findOrFail($id);
        $this->locations->delete($request->user(), $location);

        return response()->success(null, 'Location deleted');
    }

    public function setDefault(Request $request, int $id): JsonResponse
    {
        $location = UserLocation::query()->where('user_id', $request->user()->id)->findOrFail($id);
        $this->locations->setDefault($request->user(), $location);

        return response()->success($location->fresh(), 'Default location updated');
    }
}
