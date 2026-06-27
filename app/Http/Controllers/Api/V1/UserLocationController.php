<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\UserLocation;
use App\Services\Audit\UserActivityLogger;
use App\Services\User\UserLocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserLocationController extends Controller
{
    public function __construct(
        private UserLocationService $locations,
        private UserActivityLogger $activityLog,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $rows = UserLocation::query()
            ->where('user_id', $request->user()->id)
            ->with(['state:id,name', 'lga:id,name', 'country:id,name'])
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
            'latitude' => ['prohibited'],
            'longitude' => ['prohibited'],
            'place_id' => ['prohibited'],
            'map_provider' => ['prohibited'],
            'location_accuracy_meters' => ['prohibited'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        $location = $this->locations->create($request->user(), $data);

        $this->activityLog->log($request->user(), 'location.created', $location, null, $request);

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
            'latitude' => ['prohibited'],
            'longitude' => ['prohibited'],
            'place_id' => ['prohibited'],
            'map_provider' => ['prohibited'],
            'location_accuracy_meters' => ['prohibited'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        $location = $this->locations->update($location, $data);

        $this->activityLog->log($request->user(), 'location.updated', $location, null, $request);

        return response()->success($location, 'Location updated');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $location = UserLocation::query()->where('user_id', $request->user()->id)->findOrFail($id);
        $this->locations->delete($request->user(), $location);

        $this->activityLog->log($request->user(), 'location.deleted', $location, ['location_id' => $location->id], $request);

        return response()->success(null, 'Location deleted');
    }

    public function setDefault(Request $request, int $id): JsonResponse
    {
        $location = UserLocation::query()->where('user_id', $request->user()->id)->findOrFail($id);
        $this->locations->setDefault($request->user(), $location);

        $this->activityLog->log($request->user(), 'location.set_default', $location, null, $request);

        return response()->success(
            $location->fresh(['state', 'lga', 'country']),
            'Default location updated'
        );
    }
}
