<?php

namespace App\Http\Controllers\Api\V1\Artisan;

use App\Http\Controllers\Controller;
use App\Models\ArtisanProfile;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicArtisanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'service_category_id' => ['nullable', 'integer', 'exists:service_categories,id'],
            'lga_id' => ['nullable', 'integer', 'exists:lgas,id'],
            'available' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'in:rating,jobs,distance'],
        ]);

        $q = ArtisanProfile::query()
            ->with(['user', 'preferredCatalogService'])
            ->where('profile_status', 'approved');

        $viewer = $request->user();
        if ($viewer instanceof User) {
            $q->where('user_id', '!=', $viewer->id);
        }

        if ($request->has('available')) {
            $q->where('is_available', $request->boolean('available'));
        }

        if ($request->filled('service_category_id')) {
            $cid = (int) $request->query('service_category_id');
            $q->where(function ($w) use ($cid): void {
                $w->whereHas('preferredCatalogService', fn ($s) => $s->where('service_category_id', $cid))
                    ->orWhereHas('services', fn ($s) => $s->where('service_category_id', $cid)->where('status', 'active'));
            });
        }

        if ($request->filled('lga_id')) {
            $lgaId = (int) $request->query('lga_id');
            $q->where(function ($w) use ($lgaId): void {
                $w->where('base_lga_id', $lgaId)
                    ->orWhereJsonContains('coverage_lga_ids', $lgaId);
            });
        }

        $sort = $request->query('sort', 'rating');
        if ($sort === 'jobs') {
            $q->orderByDesc('total_jobs');
        } else {
            $q->orderByDesc('average_rating')->orderByDesc('total_jobs');
        }

        $paginator = $q->paginate(15);

        return response()->success($paginator);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $profile = ArtisanProfile::query()
            ->with([
                'user',
                'preferredCatalogService',
                'services' => fn ($q) => $q->where('status', 'active')->with([
                    'serviceCategory',
                    'service',
                    'portfolioPhotos' => fn ($q2) => $q2->where('is_visible', true)
                        ->whereNotNull('artisan_service_id')
                        ->orderBy('sort_order'),
                ]),
                'certifications' => fn ($q) => $q->where('is_visible', true),
                'portfolioPhotos' => fn ($q) => $q->where('is_visible', true)
                    ->whereNotNull('artisan_service_id')
                    ->orderBy('sort_order'),
                'availability',
                'baseLga',
            ])
            ->where('profile_status', 'approved')
            ->findOrFail($id);

        $viewer = $request->user();
        if ($viewer instanceof User && (int) $profile->user_id === (int) $viewer->id) {
            abort(404);
        }

        return response()->success(['portfolio' => $profile]);
    }
}
