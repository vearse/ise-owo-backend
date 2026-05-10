<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Artisan;

use App\Http\Controllers\Controller;
use App\Models\ArtisanProfile;
use App\Services\Artisan\ArtisanGrowthProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ArtisanGrowthController extends Controller
{
    public function __construct(
        private ArtisanGrowthProgressService $growthProgress,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        $profile = ArtisanProfile::query()->firstOrCreate(
            ['user_id' => $user->id],
            ['profile_status' => 'incomplete']
        );

        return response()->success($this->growthProgress->buildPayload($profile));
    }
}
