<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Showcase;

use App\Http\Controllers\Controller;
use App\Services\Showcase\ShowcasePublicQueryService;
use Illuminate\Http\JsonResponse;

final class ShowcasePortfolioVideosController extends Controller
{
    public function __construct(
        private ShowcasePublicQueryService $queries,
    ) {}

    public function __invoke(string $username): JsonResponse
    {
        return response()->success([
            'videos' => $this->queries->portfolioVideosForUsername($username),
        ]);
    }
}
