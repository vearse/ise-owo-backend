<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Services;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCatalogServiceRequest;
use App\Http\Requests\Admin\ToggleCatalogServiceActiveRequest;
use App\Http\Requests\Admin\UpdateCatalogServiceRequest;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Services\Admin\AdminCatalogService;
use Illuminate\Http\RedirectResponse;

final class AdminCatalogServiceController extends Controller
{
    public function __construct(
        private AdminCatalogService $catalog,
    ) {}

    public function store(StoreCatalogServiceRequest $request, ServiceCategory $category): RedirectResponse
    {
        $this->catalog->createService($category, $request->validated(), $request->user('admin'));

        return redirect()->route('admin.catalog.index')->with('success', 'Service created.');
    }

    public function update(UpdateCatalogServiceRequest $request, Service $service): RedirectResponse
    {
        $this->catalog->updateService($service, $request->validated(), $request->user('admin'));

        return redirect()->route('admin.catalog.index')->with('success', 'Service updated.');
    }

    public function setActive(ToggleCatalogServiceActiveRequest $request, Service $service): RedirectResponse
    {
        $this->catalog->setServiceActive(
            $service,
            (bool) $request->validated('is_active'),
            $request->user('admin'),
        );

        return redirect()->back()->with('success', 'Service status updated.');
    }
}
