<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Showcase;

use App\Http\Controllers\Controller;
use App\Models\ShowcaseVideo;
use App\Models\User;
use App\Services\Showcase\ShowcaseViewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ShowcaseViewController extends Controller
{
    public function __construct(
        private ShowcaseViewService $views,
    ) {}

    public function store(Request $request, string $uuid): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $input = $request->validate([
            'session_key' => ['nullable', 'string', 'max:64'],
            'completed' => ['sometimes', 'boolean'],
            'watch_ms' => ['nullable', 'integer', 'min:0', 'max:3600000'],
        ]);

        $video = ShowcaseVideo::query()
            ->where('uuid', $uuid)
            ->orWhereHas('videoMedia', fn ($q) => $q->where('uuid', $uuid))
            ->firstOrFail();

        $result = $this->views->record(
            $user,
            $video,
            isset($input['session_key']) ? (string) $input['session_key'] : null,
            (bool) ($input['completed'] ?? false),
            isset($input['watch_ms']) ? (int) $input['watch_ms'] : 0,
        );

        return response()->success($result);
    }
}
