<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\MessageType;
use App\Http\Controllers\Controller;
use App\Http\Resources\MessageResource;
use App\Models\Conversation;
use App\Models\Job;
use App\Models\User;
use App\Services\Chat\ConversationService;
use App\Services\Chat\MessageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ConversationMessageController extends Controller
{
    public function __construct(
        private MessageService $messages,
        private ConversationService $conversations,
    ) {}

    public function index(Request $request, string $uuid): JsonResponse
    {
        $conversation = $this->findConversation($request, $uuid);
        $this->authorize('view', $conversation);

        $beforeId = $request->filled('before_id') ? (int) $request->query('before_id') : null;

        $messages = $this->messages->listMessages($conversation, $beforeId);

        $messages->each(function ($message) use ($conversation): void {
            $message->setAttribute(
                'decrypted_body',
                $this->messages->decryptBody($message, $conversation),
            );
        });

        return response()->success(MessageResource::collection($messages));
    }

    public function store(Request $request, string $uuid): JsonResponse
    {
        $conversation = $this->findConversation($request, $uuid);
        $this->authorize('send', $conversation);

        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $data = $request->validate([
            'type' => ['required', 'string', Rule::in([MessageType::Text->value, MessageType::Image->value])],
            'body' => ['required', 'string', 'max:2048'],
        ]);

        $type = MessageType::from($data['type']);

        try {
            $message = match ($type) {
                MessageType::Text => $this->messages->sendText($conversation, $user, $data['body']),
                MessageType::Image => $this->messages->sendImage($conversation, $user, $data['body']),
                default => throw ValidationException::withMessages(['type' => ['Unsupported message type.']]),
            };
        } catch (ValidationException $e) {
            throw $e;
        }

        $message->setAttribute(
            'decrypted_body',
            $this->messages->decryptBody($message, $conversation),
        );

        return response()->created(new MessageResource($message), 'Message sent.');
    }

    public function markRead(Request $request, string $uuid): JsonResponse
    {
        $conversation = $this->findConversation($request, $uuid);
        $this->authorize('read', $conversation);

        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $updated = $this->messages->markRead($conversation, $user);

        return response()->success([
            'marked_count' => $updated,
        ]);
    }

    private function findConversation(Request $request, string $uuid): Conversation
    {
        $conversation = Conversation::query()->where('uuid', $uuid)->first();

        if (! $conversation instanceof Conversation) {
            abort(404, 'Conversation not found.');
        }

        $conversation->loadMissing('job');
        if ($conversation->job instanceof Job) {
            $this->conversations->closeExpiredWindDowns($conversation->job);
            $conversation->refresh();
        }

        return $conversation;
    }
}
