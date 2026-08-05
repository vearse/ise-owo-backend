<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Marketing\PublicServicesCatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class ServiceCategoryController extends Controller
{
    /** Bumped when catalog shape or resolution logic changes (clears stale cache). */
    private const CACHE_KEY = 'api:v1:services_catalog_v9';

    private const CACHE_TTL_SECONDS = 300;

    public function __construct(
        private PublicServicesCatalogService $catalog,
    ) {}

    public function index(): JsonResponse
    {
        $payload = Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, function (): array {
            return ['groups' => $this->catalog->buildGroups()];
        });

        return response()->success($payload);
    }
}
