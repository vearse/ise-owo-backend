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
                'services' => static fn ($q) => $q->with(['packages' => static fn ($pq) => $pq->orderBy('sort_order')->orderBy('id')])
                    ->orderBy('sort_order')
                    ->orderBy('id'),
            ])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $totalServices = 0;
        $activeServices = 0;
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
            $services = $cat->services->map(function (Service $service) use ($rawGroup, &$totalServices, &$activeServices): array {
                $totalServices++;
                if ($service->is_active) {
                    $activeServices++;
                }

                return [
                    'id' => $service->id,
                    'name' => $service->name,
                    'slug' => $service->slug,
                    'description' => $service->description,
                    'icon' => $service->icon,
                    'price' => $service->price,
                    'avg_hours' => $service->avg_hours,
                    'is_active' => (bool) $service->is_active,
                    'packages_count' => $service->packages->count(),
                    'packages' => $service->packages->map(static fn ($pkg): array => [
                        'id' => $pkg->id,
                        'name' => $pkg->name,
                        'description' => $pkg->description,
                        'price' => $pkg->price,
                        'estimated_hours' => $pkg->estimated_hours,
                        'requires_materials' => (bool) $pkg->requires_materials,
                        'is_active' => (bool) $pkg->is_active,
                    ])->values()->all(),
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
            'stats' => [
                'total' => $totalServices,
                'active' => $activeServices,
                'inactive' => $totalServices - $activeServices,
            ],
            'can_create' => $admin->can('services.create'),
            'can_update' => $admin->can('services.update'),
        ]);
    }
}
