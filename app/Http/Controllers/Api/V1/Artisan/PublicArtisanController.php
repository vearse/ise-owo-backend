<?php

namespace App\Http\Controllers\Api\V1\Artisan;

use App\Http\Controllers\Controller;
use App\Models\ArtisanProfile;
use App\Models\JobReview;
use App\Models\User;
use App\Services\Artisan\ArtisanReadinessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicArtisanController extends Controller
{
    public function __construct(
        private ArtisanReadinessService $readiness,
    ) {}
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
                    'packages',
                    'portfolioPhotos' => fn ($q2) => $q2->where('is_visible', true)
                        ->orderBy('sort_order')
                        ->orderBy('id'),
                ]),
                'certifications' => fn ($q) => $q->where('is_visible', true),
                'portfolioPhotos' => fn ($q) => $q->where('is_visible', true)
                    ->orderBy('sort_order')
                    ->orderBy('id'),
                'availability',
                'baseLga',
                'baseState',
            ])
            ->where('profile_status', 'approved')
            ->findOrFail($id);

        $viewer = $request->user();
        if ($viewer instanceof User && (int) $profile->user_id === (int) $viewer->id) {
            abort(404);
        }

        if ($profile->completeness_score === null) {
            $profile->setAttribute(
                'completeness_score',
                $this->readiness->getReadinessReport($profile)->completion
            );
        }

        return response()->success(['portfolio' => $profile]);
    }

    public function reviews(Request $request, int $id): JsonResponse
    {
        $profile = ArtisanProfile::query()
            ->where('profile_status', 'approved')
            ->findOrFail($id);

        $viewer = $request->user();
        if ($viewer instanceof User && (int) $profile->user_id === (int) $viewer->id) {
            abort(404);
        }

        $request->validate([
            'service_category_id' => ['nullable', 'integer', 'exists:service_categories,id'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $q = JobReview::query()
            ->where('artisan_profile_id', $profile->id)
            ->where('is_published', true)
            ->with(['customer:id,name,avatar', 'serviceCategory:id,name']);

        if ($request->filled('service_category_id')) {
            $q->where('service_category_id', (int) $request->query('service_category_id'));
        }

        $perPage = min(50, max(1, (int) $request->query('per_page', 20)));

        return response()->success($q->orderByDesc('id')->paginate($perPage));
    }
}
