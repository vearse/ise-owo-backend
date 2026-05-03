<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Services;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ServiceCatalogController extends Controller
{
    public function index(Request $request): Response
    {
        $servicesPaginator = Service::query()
            ->with('category:id,name,group')
            ->orderBy('service_category_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(min(60, max(10, (int) $request->input('per_page', 30))))
            ->withQueryString();

        $servicesPaginator->getCollection()->transform(static function (Service $service): Service {
            $raw = $service->category?->group;
            $service->setAttribute('catalog_group_label', ServiceCategory::catalogGroupLabel($raw));
            $service->setAttribute('catalog_group_key', ServiceCategory::catalogGroupKey($raw));

            return $service;
        });

        return Inertia::render('Admin/Services/Index', ['servicesPaginator' => $servicesPaginator]);
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        unset($request, $service);

        return redirect()->back();
    }
}
