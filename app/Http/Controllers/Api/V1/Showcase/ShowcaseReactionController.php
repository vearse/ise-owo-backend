<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Showcase;

use App\Enums\ShowcaseReactionType;
use App\Http\Controllers\Controller;
use App\Models\ShowcaseVideo;
use App\Models\User;
use App\Services\Showcase\ShowcaseReactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class ShowcaseReactionController extends Controller
{
    public function __construct(
        private ShowcaseReactionService $reactions,
    ) {}

    public function store(Request $request, string $uuid): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $input = $request->validate([
            'type' => ['required', Rule::enum(ShowcaseReactionType::class)],
        ]);

        $video = ShowcaseVideo::query()
            ->where('uuid', $uuid)
            ->orWhereHas('videoMedia', fn ($q) => $q->where('uuid', $uuid))
            ->firstOrFail();
        $type = ShowcaseReactionType::from($input['type']);

        return response()->success(
            $this->reactions->toggle($user, $video, $type),
        );
    }

    public function destroy(Request $request, string $uuid, string $type): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $reactionType = ShowcaseReactionType::tryFrom($type);
        abort_if($reactionType === null, 404);

        $video = ShowcaseVideo::query()
            ->where('uuid', $uuid)
            ->orWhereHas('videoMedia', fn ($q) => $q->where('uuid', $uuid))
            ->firstOrFail();

        return response()->success(
            $this->reactions->remove($user, $video, $reactionType),
        );
    }
}
