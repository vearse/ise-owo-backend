<?php

declare(strict_types=1);

namespace App\Services\Chat;

use App\Enums\ChatSystemMessageKey;
use App\Enums\ConversationStatus;
use App\Enums\ConversationType;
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
        $artisanId = ChatAvailability::resolveArtisanId($job);

        if ($job->customer_id === null || $artisanId === null) {
            return null;
        }

        if (! ChatAvailability::jobAllowsChat($job)) {
            return null;
        }

        $existing = Conversation::query()->where('job_id', $job->id)->first();

        if ($existing instanceof Conversation) {
            return $this->reopenAfterAccept($job, $existing);
        }

        return DB::transaction(function () use ($job, $artisanId): Conversation {
            $recurringOccurrenceId = null;
            if ($job->recurring_plan_id) {
                $recurringOccurrenceId = RecurringOccurrence::query()
                    ->where('job_id', $job->id)
                    ->value('id');
            }

            $conversation = Conversation::query()->create([
                'type' => ConversationType::Job,
                'job_id' => $job->id,
                'recurring_occurrence_id' => $recurringOccurrenceId,
                'customer_id' => $job->customer_id,
                'artisan_id' => $artisanId,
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
        // Keep the recurring plan's agreed artisan when the per-visit job has no explicit
        // artisan yet; never null out an existing counterparty.
        $artisanId = ChatAvailability::resolveArtisanId($job) ?? $conversation->artisan_id;

        return DB::transaction(function () use ($artisanId, $conversation): Conversation {
            $conversation->update([
                'artisan_id' => $artisanId,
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
        $this->closeExpiredWindDowns($job);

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

    /**
     * After completion, chat stays open for a short wind-down window then closes.
     */
    public function beginWindDownForCompletedJob(Job $job): void
    {
        $conversation = Conversation::query()->where('job_id', $job->id)->first();

        if (! $conversation instanceof Conversation) {
            return;
        }

        $completedAt = $job->completed_at ?? now();
        $windDownUntil = $completedAt->copy()->addHours(ChatAvailability::COMPLETED_CHAT_HOURS);

        DB::transaction(function () use ($conversation, $windDownUntil): void {
            $conversation->update(['wind_down_until' => $windDownUntil]);

            $alreadyLogged = Message::query()
                ->where('conversation_id', $conversation->id)
                ->where('type', MessageType::System->value)
                ->where('body', ChatSystemMessageKey::ChatWindDown->value)
                ->exists();

            if (! $alreadyLogged) {
                $this->messages->insertSystemMessage($conversation, ChatSystemMessageKey::ChatWindDown);
            }
        });
    }

    /**
     * Close conversations whose post-completion chat window has elapsed.
     */
    public function closeExpiredWindDowns(?Job $job = null): void
    {
        $query = Conversation::query()
            ->where('status', ConversationStatus::Active->value)
            ->whereNotNull('wind_down_until')
            ->where('wind_down_until', '<=', now());

        if ($job instanceof Job) {
            $query->where('job_id', $job->id);
        }

        $query->with('job')->get()->each(function (Conversation $conversation): void {
            $linkedJob = $conversation->job;
            if ($linkedJob instanceof Job && ChatAvailability::completedChatWindowOpen($linkedJob)) {
                return;
            }

            $this->close($conversation, ChatSystemMessageKey::ConversationClosed);
        });
    }
}
