<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ConversationResource;
use App\Models\Conversation;
use App\Models\Job;
use App\Models\User;
use App\Services\Chat\ConversationService;
use App\Services\Chat\MessageService;
use App\Support\Chat\ChatAvailability;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConversationController extends Controller
{
    public function __construct(
        private MessageService $messages,
        private ConversationService $conversations,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $conversations = Conversation::query()
            ->activeForUser((int) $user->id)
            ->where('type', \App\Enums\ConversationType::Job->value)
            ->with(['job.recurringPlan', 'customer', 'artisan'])
            ->get();

        return response()->success(ConversationResource::collection($conversations));
    }

    public function unreadTotal(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return response()->success([
            'total' => $this->messages->unreadTotalForUser((int) $user->id),
        ]);
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $conversation = $this->findConversation($request, $uuid);
        $this->authorize('view', $conversation);

        $conversation->load(['job.recurringPlan', 'customer', 'artisan']);

        return response()->success(new ConversationResource($conversation));
    }

    public function forJob(Request $request, string $jobUuid): JsonResponse
    {
        $job = Job::query()->where('uuid', $jobUuid)->firstOrFail();
        $this->authorize('view', $job);

        $this->conversations->closeExpiredWindDowns($job);

        if (! ChatAvailability::jobAllowsChat($job)) {
            return response()->json([
                'success' => false,
                'message' => 'Chat is not available for this booking yet.',
                'data' => [
                    'chat_available' => false,
                    'open_at_status' => ChatAvailability::openAtStatus()->value,
                ],
            ], 403);
        }

        $conversation = $this->conversations->ensureForJob($job);

        if (! $conversation instanceof Conversation) {
            abort(404, 'Conversation not found.');
        }

        $this->authorize('view', $conversation);

        $conversation->load(['job.recurringPlan', 'customer', 'artisan']);

        return response()->success(new ConversationResource($conversation));
    }

    private function findConversation(Request $request, string $uuid): Conversation
    {
        $conversation = Conversation::query()->where('uuid', $uuid)->first();

        if (! $conversation instanceof Conversation) {
            abort(404, 'Conversation not found.');
        }

        return $conversation;
    }
}
