<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Showcase;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Showcase\ShowcasePublicQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ShowcaseArtisanClipsController extends Controller
{
    public function __construct(
        private ShowcasePublicQueryService $queries,
    ) {}

    public function __invoke(Request $request, string $username): JsonResponse
    {
        $viewer = $request->user();
        abort_unless($viewer instanceof User || $viewer === null, 401);

        return response()->success(
            $this->queries->artisanByUsername($username, $viewer instanceof User ? $viewer : null),
        );
    }
}
