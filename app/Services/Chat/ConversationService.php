<?php

declare(strict_types=1);

namespace App\Services\Chat;

use App\Enums\ChatSystemMessageKey;
use App\Enums\ConversationStatus;
use App\Enums\MessageType;
use App\Models\Conversation;
use App\Models\ConversationKey;
use App\Models\Job;
use App\Models\Message;
use App\Models\RecurringOccurrence;
use App\Support\Chat\ChatAvailability;
use Illuminate\Support\Facades\DB;

final class ConversationService
{
    public function __construct(
        private MessageService $messages,
        private MessageEncryptionService $encryption,
    ) {}

    public function openForJob(Job $job): ?Conversation
    {
        if ($job->customer_id === null || $job->artisan_id === null) {
            return null;
        }

        if (! ChatAvailability::jobAllowsChat($job)) {
            return null;
        }

        $existing = Conversation::query()->where('job_id', $job->id)->first();

        if ($existing instanceof Conversation) {
            return $this->reopenAfterAccept($job, $existing);
        }

        return DB::transaction(function () use ($job): Conversation {
            $recurringOccurrenceId = null;
            if ($job->recurring_plan_id) {
                $recurringOccurrenceId = RecurringOccurrence::query()
                    ->where('job_id', $job->id)
                    ->value('id');
            }

            $conversation = Conversation::query()->create([
                'job_id' => $job->id,
                'recurring_occurrence_id' => $recurringOccurrenceId,
                'customer_id' => $job->customer_id,
                'artisan_id' => $job->artisan_id,
                'status' => ConversationStatus::Active,
            ]);

            $rawKey = $this->encryption->generateRawKey();

            ConversationKey::query()->create([
                'conversation_id' => $conversation->id,
                'encrypted_key' => $this->encryption->wrapConversationKey($rawKey),
            ]);

            $this->messages->insertSystemMessage($conversation, ChatSystemMessageKey::JobAccepted);

            return $conversation->fresh(['key']);
        });
    }

    public function reopenAfterAccept(Job $job, Conversation $conversation): Conversation
    {
        return DB::transaction(function () use ($job, $conversation): Conversation {
            $conversation->update([
                'artisan_id' => $job->artisan_id,
                'status' => ConversationStatus::Active,
                'closed_at' => null,
            ]);

            return $conversation->fresh(['key']);
        });
    }

    public function pauseForRedispatch(Job $job): void
    {
        $conversation = Conversation::query()->where('job_id', $job->id)->first();

        if (! $conversation instanceof Conversation) {
            return;
        }

        DB::transaction(function () use ($conversation): void {
            $conversation->update([
                'status' => ConversationStatus::Closed,
                'closed_at' => now(),
            ]);

            $this->messages->insertSystemMessage($conversation, ChatSystemMessageKey::ArtisanChanged);
        });
    }

    public function close(Conversation $conversation, ?ChatSystemMessageKey $reason = null): Conversation
    {
        return DB::transaction(function () use ($conversation, $reason): Conversation {
            $conversation->update([
                'status' => ConversationStatus::Closed,
                'closed_at' => now(),
            ]);

            if ($reason instanceof ChatSystemMessageKey) {
                $this->messages->insertSystemMessage($conversation, $reason);
            }

            return $conversation->fresh();
        });
    }

    public function reopenForDispute(Job $job): void
    {
        $conversation = Conversation::query()->where('job_id', $job->id)->first();

        if (! $conversation instanceof Conversation) {
            return;
        }

        DB::transaction(function () use ($conversation): void {
            $conversation->update([
                'status' => ConversationStatus::Active,
                'closed_at' => null,
                'wind_down_until' => null,
            ]);
        });
    }

    public function ensureForJob(Job $job): ?Conversation
    {
        $conversation = Conversation::query()->where('job_id', $job->id)->first();

        if ($conversation instanceof Conversation) {
            if (ChatAvailability::jobAllowsChat($job) && $conversation->status !== ConversationStatus::Active) {
                return $this->reopenAfterAccept($job, $conversation);
            }

            return $conversation;
        }

        return $this->openForJob($job);
    }

    /**
     * Append a centered system line to the job chat when status changes (idempotent per key).
     */
    public function recordStatusMessage(Job $job, ChatSystemMessageKey $key): void
    {
        $conversation = Conversation::query()->where('job_id', $job->id)->first();

        if (! $conversation instanceof Conversation) {
            return;
        }

        $alreadyLogged = Message::query()
            ->where('conversation_id', $conversation->id)
            ->where('type', MessageType::System->value)
            ->where('body', $key->value)
            ->exists();

        if ($alreadyLogged) {
            return;
        }

        $this->messages->insertSystemMessage($conversation, $key);
    }
}
