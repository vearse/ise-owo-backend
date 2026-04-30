<?php

namespace App\Http\Controllers\Api\V1\Artisan;

use App\Http\Controllers\Controller;
use App\Services\Artisan\ArtisanAvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ArtisanAvailabilityController extends Controller
{
    public function __construct(
        private ArtisanAvailabilityService $availability,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');

        return response()->success($profile->availability()->orderBy('day_of_week')->get());
    }

    public function update(Request $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile ?? $request->user()->artisanProfile()->create(['profile_status' => 'incomplete']);
        $data = $request->validate([
            'schedule' => ['required', 'array', 'size:7'],
            'schedule.*.day_of_week' => ['required', 'integer', 'min:0', 'max:6'],
            'schedule.*.start_time' => ['required', 'date_format:H:i'],
            'schedule.*.end_time' => ['required', 'date_format:H:i'],
            'schedule.*.is_available' => ['sometimes', 'boolean'],
        ]);

        $this->availability->upsertWeekly($profile, $data['schedule']);

        return response()->success($profile->fresh()->availability()->orderBy('day_of_week')->get(), 'Availability saved.');
    }
}
