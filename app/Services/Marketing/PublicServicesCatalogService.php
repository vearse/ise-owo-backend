<?php

declare(strict_types=1);

namespace App\Services\Marketing;

use App\Http\Resources\CatalogCategoryResource;
use App\Models\ServiceCategory;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

final class PublicServicesCatalogService
{
    /**
     * @return list<array{key: string, label: string, categories: list<array<string, mixed>>}>
     */
    public function buildGroups(): array
    {
        if (! Schema::hasTable('service_categories')) {
            return [];
        }

        $query = ServiceCategory::query()->active()->ordered();

        if (Schema::hasTable('services')) {
            $query->with([
                'services' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->orderBy('id')->withCount([
                    'approvedActiveArtisanServices as available_artisans_count',
                ]),
                'services.packages' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->orderBy('id'),
            ]);
        }

        $rows = $query->get();

        $grouped = [];
        foreach ($rows as $cat) {
            $rawGroup = $cat->group ?? 'other';
            $label = ServiceCategory::catalogGroupLabel($rawGroup);
            $key = ServiceCategory::catalogGroupKey($rawGroup);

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
     * @param  list<array{key: string, label: string, categories: list<array<string, mixed>>}>  $groups
     * @return list<array<string, mixed>>
     */
    public function flattenCategories(array $groups): array
    {
        $flat = [];

        foreach ($groups as $group) {
            foreach ($group['categories'] as $category) {
                $services = is_array($category['services'] ?? null) ? $category['services'] : [];
                if ($services === []) {
                    continue;
                }

                $flat[] = array_merge($category, [
                    'group_key' => $group['key'],
                    'group_label' => $group['label'],
                ]);
            }
        }

        return $flat;
    }

    /**
     * @param  list<array<string, mixed>>  $categories
     * @return list<string>
     */
    public function pickFeaturedCategorySlugs(array $categories, int $limit = 3): array
    {
        /** @var Collection<int, array<string, mixed>> $pool */
        $pool = collect($categories);

        return $pool->shuffle()->take(min($limit, $pool->count()))->pluck('slug')->values()->all();
    }
}
