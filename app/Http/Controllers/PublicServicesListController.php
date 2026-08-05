<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Marketing\PublicServicesCatalogService;
use Inertia\Inertia;
use Inertia\Response;

final class PublicServicesListController extends Controller
{
    public function __invoke(PublicServicesCatalogService $catalog): Response
    {
        $groups = $catalog->buildGroups();
        $categories = $catalog->flattenCategories($groups);

        return Inertia::render('Services/List', [
            'categories' => $categories,
            'featuredCategorySlugs' => $catalog->pickFeaturedCategorySlugs($categories),
        ]);
    }
}
