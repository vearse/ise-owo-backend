<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Services;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ServiceCatalogController extends Controller
{
    public function index(Request $request): Response
    {
        $services = Service::query()
            ->with('category:id,name')
            ->orderBy('service_category_id')
            ->paginate(min(60, max(10, (int) $request->input('per_page', 30))))
            ->withQueryString();

        return Inertia::render('Admin/Services/Index', ['servicesPaginator' => $services]);
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        unset($request, $service);

        return redirect()->back();
    }
}
