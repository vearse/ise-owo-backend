<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ArtisanProfile;
use App\Models\User;
use App\Services\Showcase\ArtisanFavouriteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ArtisanFavouriteController extends Controller
{
    public function __construct(
        private ArtisanFavouriteService $favourites,
    ) {}

    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $profile = ArtisanProfile::query()->findOrFail($id);

        return response()->success([
            'favourited' => $this->favourites->isFavourited($user, $profile),
            'artisan_profile_id' => $profile->id,
        ]);
    }

    public function store(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $profile = ArtisanProfile::query()->findOrFail($id);
        $this->favourites->favourite($user, $profile);

        return response()->success([
            'favourited' => true,
            'artisan_profile_id' => $profile->id,
        ], 'Artisan favourited.');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $profile = ArtisanProfile::query()->findOrFail($id);
        $this->favourites->unfavourite($user, $profile);

        return response()->success([
            'favourited' => false,
            'artisan_profile_id' => $profile->id,
        ], 'Artisan unfavourited.');
    }
}
