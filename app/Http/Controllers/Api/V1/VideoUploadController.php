<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\DirectVideoUploadContext;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\VideoMedia;
use App\Services\VideoCdn\DirectVideoUploadService;
use App\Services\VideoCdn\VideoCdnManager;
use App\Services\VideoCdn\VideoMediaDestroyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

final class VideoUploadController extends Controller
{
    public function __construct(
        private VideoCdnManager $cdn,
        private DirectVideoUploadService $uploads,
        private VideoMediaDestroyService $destroyer,
    ) {}

    public function config(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            abort_unless($user instanceof User, 401);
    
            $data = $request->validate([
                'context' => ['required', 'string', Rule::in(DirectVideoUploadContext::strings())],
                'title' => ['nullable', 'string', 'max:255'],
            ]);

            if (! $this->cdn->isConfigured()) {
                info('Video CDN is not configured on this server.');
                return response()->json([
                    'message' => 'Video CDN is not configured on this server.',
                    'hint' => 'Set BUNNY_STREAM_LIBRARY_ID and BUNNY_STREAM_API_KEY in .env, then restart the backend (or run php artisan config:clear).',
                ], Response::HTTP_SERVICE_UNAVAILABLE);
            }

            $context = DirectVideoUploadContext::from($data['context']);

            return response()->success($this->uploads->configPayload($context, $user, $data));
        } catch (\Exception $e) {
            report($e);

            return response()->error($e->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    public function confirm(Request $request): JsonResponse
    {
        
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $idempotencyKey = $request->header('Idempotency-Key');
        /** @phpstan-ignore argument.type */
        $payload = $this->uploads->confirm($user, $request->all(), $idempotencyKey);

        return response()->success($payload, 'Video upload confirmed.');
    }

    public function destroy(Request $request, string $uuid): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        if ($uuid === '' || ! preg_match('#^[0-9a-f\-]{36}$#i', $uuid)) {
            return response()->json(['message' => 'Invalid video id.'], 404);
        }

        $row = VideoMedia::query()->where('uuid', $uuid)->firstOrFail();
        $this->destroyer->destroyForUser($user, $row);

        return response()->success(null, 'Video removed.');
    }
}
