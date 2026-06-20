<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Reports;

use App\Http\Controllers\Controller;
use App\Models\ServiceCollection;
use App\Services\Admin\AdminServiceCollectionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class IseOwoBundleController extends Controller
{
    public function __construct(
        private AdminServiceCollectionService $bundles,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Admin/Reports/IseOwoBundles/Index', [
            'collections' => $this->bundles->listSummaries(),
        ]);
    }

    public function show(ServiceCollection $serviceCollection): Response
    {
        return Inertia::render('Admin/Reports/IseOwoBundles/Show', $this->bundles->detailPayload($serviceCollection));
    }

    public function update(Request $request, ServiceCollection $serviceCollection): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'icon' => ['nullable', 'string', 'max:255'],
            'group' => ['nullable', 'string', 'max:64'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $this->bundles->updateMetadata($serviceCollection, $data);

        return redirect()->back()->with('success', 'Bundle updated.');
    }

    public function syncItems(Request $request, ServiceCollection $serviceCollection): RedirectResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.service_id' => ['required', 'integer', 'exists:services,id'],
            'items.*.step_order' => ['required', 'integer', 'min:1', 'max:999'],
            'items.*.notes' => ['nullable', 'string', 'max:2000'],
            'items.*.is_optional' => ['sometimes', 'boolean'],
        ]);

        $this->bundles->syncItems($serviceCollection, $data['items']);

        return redirect()->back()->with('success', 'Bundle services updated.');
    }

    public function setActive(Request $request, ServiceCollection $serviceCollection): RedirectResponse
    {
        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $this->bundles->setActive($serviceCollection, (bool) $data['is_active']);

        return redirect()->back()->with('success', 'Bundle visibility updated.');
    }
}
