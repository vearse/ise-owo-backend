<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Services;

use App\Http\Controllers\Controller;
use App\Models\ServiceCategory;
use Inertia\Inertia;
use Inertia\Response;

final class ServiceCategoryCatalogController extends Controller
{
    public function index(): Response
    {
        $rows = ServiceCategory::query()
            ->withCount(['services'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $groupMap = [];
        $groupOrder = [];

        foreach ($rows as $cat) {
            $key = ServiceCategory::catalogGroupKey($cat->group);

            if (! isset($groupMap[$key])) {
                $groupMap[$key] = [
                    'key' => $key,
                    'label' => ServiceCategory::catalogGroupLabel($cat->group),
                    'categories' => [],
                ];
                $groupOrder[] = $key;
            }

            $groupMap[$key]['categories'][] = [
                'id' => $cat->id,
                'name' => $cat->name,
                'slug' => $cat->slug,
                'is_active' => (bool) $cat->is_active,
                'services_count' => $cat->services_count,
                'group' => $cat->group,
            ];
        }

        $categoriesByGroup = array_values(array_map(fn (string $k): array => $groupMap[$k], $groupOrder));

        return Inertia::render('Admin/ServiceCategories/Index', [
            'categoriesByGroup' => $categoriesByGroup,
        ]);
    }
}
