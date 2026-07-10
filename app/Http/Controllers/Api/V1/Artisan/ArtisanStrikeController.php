<?php

namespace App\Http\Controllers\Api\V1\Artisan;

use App\Http\Controllers\Controller;
use App\Models\ArtisanStrike;
use App\Services\Artisan\StrikeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ArtisanStrikeController extends Controller
{
    public function __construct(private StrikeService $strikes) {}

    public function index(Request $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        if (! $profile) {
            return response()->success(['strikes' => [], 'suspension' => null]);
        }

        $strikes = ArtisanStrike::query()
            ->where('artisan_profile_id', $profile->id)
            ->with('job:id,uuid,title')
            ->orderByDesc('created_at')
            ->limit(50)
            ->get()
            ->map(fn (ArtisanStrike $s) => [
                'id' => $s->id,
                'reason_code' => $s->reason_code,
                'description' => $s->description,
                'suspension_hours' => (float) $s->suspension_hours,
                'suspended_until' => $s->suspended_until?->toIso8601String(),
                'status' => $s->status->value,
                'created_at' => $s->created_at?->toIso8601String(),
                'job' => $s->job ? ['uuid' => $s->job->uuid, 'title' => $s->job->title] : null,
            ]);

        return response()->success([
            'active_strike_count' => $profile->active_strike_count,
            'suspended_until' => $profile->suspended_until?->toIso8601String(),
            'hours_remaining' => $this->strikes->suspensionHoursRemaining($profile),
            'is_suspended' => $this->strikes->isStrikeSuspended($profile),
            'strikes' => $strikes,
        ]);
    }
}
