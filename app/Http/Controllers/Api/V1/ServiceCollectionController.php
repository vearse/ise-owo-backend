<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CollectionGroup;
use App\Http\Controllers\Controller;
use App\Http\Resources\ServiceCollectionResource;
use App\Models\ServiceCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ServiceCollectionController extends Controller
{
    private const CACHE_KEY = 'api:v1:service_collections_v2';

    private const CACHE_TTL_SECONDS = 300;

    public function index(Request $request): JsonResponse
    {
        $group = $request->query('group');
        $search = trim((string) $request->query('q', ''));

        $cacheKey = self::CACHE_KEY.':'.md5(json_encode([$group, $search]));

        $payload = Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($group, $search): array {
            $query = ServiceCollection::query()
                ->where('is_active', true)
                ->with([
                    'tiers' => fn ($q) => $q->select('id', 'service_collection_id', 'estimated_hours')->orderBy('sort_order'),
                ])
                ->withCount(['items', 'tiers'])
                ->orderBy('sort_order')
                ->orderBy('id');

            if ($group !== null && $group !== '' && $group !== 'all') {
                $query->where('group', $group);
            }

            if ($search !== '') {
                $query->where(function ($q) use ($search): void {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            }

            $collections = $query->get();

            return [
                'collections' => ServiceCollectionResource::collection($collections)->resolve(request()),
                'groups' => collect(CollectionGroup::filterChips())
                    ->map(fn (CollectionGroup $g) => [
                        'key' => $g->value,
                        'label' => $g->label(),
                    ])
                    ->values()
                    ->all(),
            ];
        });

        return response()->success($payload);
    }

    public function show(string $slug): JsonResponse
    {
        $cacheKey = self::CACHE_KEY.':show:'.$slug;

        $payload = Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($slug): array {
            $collection = ServiceCollection::query()
                ->where('slug', $slug)
                ->where('is_active', true)
                ->with([
                    'items' => fn ($q) => $q->orderBy('step_order')->with('service'),
                    'tiers' => fn ($q) => $q->orderBy('sort_order'),
                ])
                ->withCount(['items', 'tiers'])
                ->firstOrFail();

            return [
                'collection' => (new ServiceCollectionResource($collection))->resolve(request()),
            ];
        });

        return response()->success($payload);
    }
}
