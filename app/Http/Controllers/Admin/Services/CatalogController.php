<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Services;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class CatalogController extends Controller
{
    public function index(Request $request): Response
    {
        $admin = $request->user('admin');
        abort_unless(
            $admin && ($admin->can('services.view') || $admin->can('services.categories.view')),
            403
        );

        $rows = ServiceCategory::query()
            ->withCount('services')
            ->with([
                'services' => static fn ($q) => $q->orderBy('sort_order')->orderBy('id'),
            ])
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

            $rawGroup = $cat->group;
            $services = $cat->services->map(static function (Service $service) use ($rawGroup): array {
                return [
                    'id' => $service->id,
                    'name' => $service->name,
                    'slug' => $service->slug,
                    'price' => $service->price,
                    'is_active' => (bool) $service->is_active,
                    'catalog_group_label' => ServiceCategory::catalogGroupLabel($rawGroup),
                    'catalog_group_key' => ServiceCategory::catalogGroupKey($rawGroup),
                ];
            })->values()->all();

            $groupMap[$key]['categories'][] = [
                'id' => $cat->id,
                'name' => $cat->name,
                'slug' => $cat->slug,
                'is_active' => (bool) $cat->is_active,
                'services_count' => $cat->services_count,
                'services' => $services,
            ];
        }

        $catalogGroups = array_values(array_map(fn (string $k): array => $groupMap[$k], $groupOrder));

        return Inertia::render('Admin/Catalog/Index', [
            'catalogGroups' => $catalogGroups,
        ]);
    }
}
