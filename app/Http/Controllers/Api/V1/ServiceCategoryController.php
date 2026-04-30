<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CatalogCategoryResource;
use App\Models\ServiceCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ServiceCategoryController extends Controller
{
    /** Bumped when catalog shape or resolution logic changes (clears stale cache). */
    private const CACHE_KEY = 'api:v1:services_catalog_v7';

    private const CACHE_TTL_SECONDS = 300;

    public function index(): JsonResponse
    {
        $payload = Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, function (): array {
            return ['groups' => $this->buildGroups()];
        });

        return response()->success($payload);
    }

    /**
     * @return list<array{key: string, label: string, categories: list<array<string, mixed>>}>
     */
    private function buildGroups(): array
    {
        $query = ServiceCategory::query()->active()->ordered();

        if (Schema::hasTable('services')) {
            $query->with([
                'services' => fn ($q) => $q->orderBy('sort_order')->orderBy('id'),
                'services.packages' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->orderBy('id'),
            ]);
        }

        $rows = $query->get();

        $grouped = [];
        foreach ($rows as $cat) {
            $rawGroup = $cat->group ?? 'other';
            $label = $this->catalogGroupLabel($rawGroup);
            $key = Str::slug($rawGroup);

            if (! isset($grouped[$key])) {
                $grouped[$key] = [
                    'key' => $key,
                    'label' => $label,
                    'categories' => [],
                ];
            }

            $grouped[$key]['categories'][] = (new CatalogCategoryResource($cat))->resolve(request());
        }

        return array_values($grouped);
    }

    /**
     * Human-readable section titles for {@see ServiceCategorySeeder} group keys.
     */
    private function catalogGroupLabel(string $raw): string
    {
        return match ($raw) {
            'care_wellness' => 'Home chores & care',
            'blue_collar' => 'Artisans',
            'home_property' => 'Home & property',
            'automotive' => 'Automotive',
            'personal_artisan' => 'Personal & Event',
            'support' => 'Tech & Support',
            default => Str::of($raw)->replace('_', ' ')->title()->toString(),
        };
    }

    

    
}
