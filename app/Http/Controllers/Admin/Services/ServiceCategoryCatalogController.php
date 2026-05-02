<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Services;

use App\Http\Controllers\Controller;
use App\Models\ServiceCategory;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ServiceCategoryCatalogController extends Controller
{
    public function index(Request $request): Response
    {
        $categoriesPaginator = ServiceCategory::query()
            ->withCount(['services'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(min(60, max(10, (int) $request->input('per_page', 35))))
            ->withQueryString();

        return Inertia::render('Admin/ServiceCategories/Index', [
            'categoriesPaginator' => $categoriesPaginator,
        ]);
    }
}
