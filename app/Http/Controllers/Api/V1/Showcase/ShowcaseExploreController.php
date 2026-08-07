<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Showcase;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Showcase\ShowcasePublicQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ShowcaseExploreController extends Controller
{
    public function __construct(
        private ShowcasePublicQueryService $queries,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:30'],
            'q' => ['nullable', 'string', 'max:120'],
            'service_category_id' => ['nullable', 'integer', 'exists:service_categories,id'],
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
            'lga_id' => ['nullable', 'integer', 'exists:lgas,id'],
            'sort' => ['nullable', 'string', 'in:trending,newest,most_viewed,nearest'],
        ]);

        $viewer = $request->user();
        abort_unless($viewer instanceof User || $viewer === null, 401);

        $paginator = $this->queries->explore(
            $viewer instanceof User ? $viewer : null,
            max(1, (int) $request->query('page', 1)),
            (int) $request->query('per_page', 12),
            $request->query('q'),
            $request->filled('service_category_id') ? (int) $request->query('service_category_id') : null,
            $request->filled('service_id') ? (int) $request->query('service_id') : null,
            $request->filled('lga_id') ? (int) $request->query('lga_id') : null,
            (string) $request->query('sort', 'trending'),
        );

        return response()->success([
            'data' => $paginator->items(),
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
        ]);
    }
}
