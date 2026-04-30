<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Location\LocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
class LocationController extends Controller
{
    public function __construct(
        private LocationService $locations,
    ) {}

    public function countries(): JsonResponse
    {
        return response()->success($this->locations->countries());
    }

    public function states(Request $request): JsonResponse
    {
        $countryId = $request->query('country_id');
        $cid = $countryId !== null && $countryId !== '' ? (int) $countryId : null;

        return response()->success($this->locations->states($cid));
    }

    public function lgas(Request $request): JsonResponse
    {
        $request->validate([
            'state_id' => ['required', 'integer', 'exists:states,id'],
        ]);

        return response()->success($this->locations->lgas((int) $request->query('state_id')));
    }
}
