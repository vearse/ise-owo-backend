<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Showcase;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Showcase\ShowcasePublicQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ShowcaseFavouritesFeedController extends Controller
{
    public function __construct(
        private ShowcasePublicQueryService $queries,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:30'],
            'cursor' => ['nullable', 'string', 'max:64'],
        ]);

        $payload = $this->queries->favouritesFeed(
            $user,
            (int) $request->query('per_page', 12),
            $request->query('cursor'),
        );

        return response()->success($payload);
    }
}
