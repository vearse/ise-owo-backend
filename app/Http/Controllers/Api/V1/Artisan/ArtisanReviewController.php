<?php

namespace App\Http\Controllers\Api\V1\Artisan;

use App\Http\Controllers\Controller;
use App\Models\JobReview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ArtisanReviewController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');

        $request->validate([
            'service_category_id' => ['nullable', 'integer', 'exists:service_categories,id'],
        ]);

        $q = JobReview::query()
            ->where('artisan_profile_id', $profile->id)
            ->where('is_published', true)
            ->with(['customer:id,name', 'serviceCategory:id,name']);

        if ($request->filled('service_category_id')) {
            $q->where('service_category_id', (int) $request->query('service_category_id'));
        }

        return response()->success($q->orderByDesc('id')->paginate(20));
    }

    public function reply(Request $request, int $id): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 400, 'No artisan profile.');

        $data = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $review = JobReview::query()
            ->where('artisan_profile_id', $profile->id)
            ->findOrFail($id);

        $review->forceFill([
            'artisan_response' => $data['message'],
            'artisan_responded_at' => now(),
        ])->save();

        return response()->success($review->fresh(), 'Reply saved.');
    }
}
