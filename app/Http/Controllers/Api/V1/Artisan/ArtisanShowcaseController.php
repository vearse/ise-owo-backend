<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Artisan;

use App\Http\Controllers\Controller;
use App\Models\ShowcaseVideo;
use App\Models\User;
use App\Services\Showcase\ShowcasePublishService;
use App\Services\Showcase\ShowcaseQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ArtisanShowcaseController extends Controller
{
    public function __construct(
        private ShowcaseQueryService $queries,
        private ShowcasePublishService $publisher,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $profile = $user->artisanProfile;
        abort_if($profile === null, 400, 'No artisan profile.');

        return response()->success($this->queries->ownerLists($profile));
    }

    public function status(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $profile = $user->artisanProfile;
        abort_if($profile === null, 400, 'No artisan profile.');

        return response()->success($this->queries->ownerStatus($profile));
    }

    public function explore(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $profile = $user->artisanProfile;
        abort_if($profile === null, 400, 'No artisan profile.');

        $page = max(1, (int) $request->query('page', 1));
        $perPage = min(30, max(1, (int) $request->query('per_page', 12)));

        $data = $this->queries->artisanExplore($profile, $page, $perPage);
        $popular = $data['popular'];

        return response()->success([
            'mine' => $data['mine'],
            'popular' => [
                'data' => $popular->items(),
                'current_page' => $popular->currentPage(),
                'last_page' => $popular->lastPage(),
                'per_page' => $popular->perPage(),
                'total' => $popular->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $input = $request->validate([
            'video_media_uuid' => ['required', 'uuid'],
            'artisan_service_id' => ['required', 'integer'],
            'caption' => ['nullable', 'string', 'max:300'],
            'location_label' => ['nullable', 'string', 'max:120'],
            'is_before_after' => ['sometimes', 'boolean'],
            'client_duration_seconds' => ['nullable', 'integer', 'min:1', 'max:60'],
        ]);

        $row = $this->publisher->publish($user, $input);

        return response()->success(
            ['showcase' => $this->queries->formatVideo($row->load(['videoMedia', 'artisanService.service']))],
            'Showcase published.',
            201,
        );
    }

    public function destroy(Request $request, string $uuid): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $row = ShowcaseVideo::query()->where('uuid', $uuid)->firstOrFail();
        $this->publisher->destroyForOwner($user, $row);

        return response()->success(null, 'Showcase removed.');
    }
}
