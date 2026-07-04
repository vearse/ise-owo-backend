<?php

declare(strict_types=1);

namespace App\Services\Support;

use App\Enums\SupportSuggestionStatus;
use App\Enums\SupportTicketStatus;
use App\Enums\UserType;
use App\Models\Admin;
use App\Models\SupportSuggestion;
use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\Support\SupportSuggestionRepliedNotification;
use App\Notifications\Support\SupportTicketRepliedNotification;
use App\Services\Audit\AuditService;
use App\Services\Notifications\PersistInboxThenPushNotifier;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Shared panel + API workflows for reviewing support tickets and suggestions.
 */
final class SupportTicketAdminService
{
    public function __construct(
        private AuditService $audit,
    ) {}

    /**
     * @return LengthAwarePaginator<int, SupportTicket>
     */
    public function paginateTickets(int $perPage, ?string $statusFilter): LengthAwarePaginator
    {
        $q = SupportTicket::query()->with(['user'])->orderByDesc('updated_at');

        if ($statusFilter !== null && $statusFilter !== '') {
            $q->where('status', $statusFilter);
        }

        return $q->paginate($perPage)->withQueryString();
    }

    /**
     * @return LengthAwarePaginator<int, SupportSuggestion>
     */
    public function paginateSuggestions(int $perPage, ?string $statusFilter): LengthAwarePaginator
    {
        $q = SupportSuggestion::query()->with(['user'])->orderByDesc('updated_at');

        if ($statusFilter !== null && $statusFilter !== '') {
            $q->where('status', $statusFilter);
        }

        return $q->paginate($perPage)->withQueryString();
    }

    public function applyTicketUpdates(
        SupportTicket $ticket,
        ?string $adminReply,
        ?SupportTicketStatus $status,
        ?User $attributedMobileAdminUser,
        ?Admin $panelActor,
    ): void {
        $previousReply = trim((string) $ticket->admin_reply);

        DB::transaction(function () use ($ticket, $adminReply, $status, $attributedMobileAdminUser, $previousReply): void {
            if ($adminReply !== null) {
                $trimmed = trim($adminReply);
                if ($trimmed !== '') {
                    $ticket->admin_reply = $trimmed;
                    $ticket->admin_replied_at = now();
                    if ($attributedMobileAdminUser instanceof User) {
                        $ticket->admin_user_id = $attributedMobileAdminUser->id;
                    }
                }
            }

            if ($status !== null) {
                $ticket->status = $status;
            }

            $ticket->save();

            $newReply = trim((string) $ticket->admin_reply);
            $replyJustAddedOrChanged = $adminReply !== null && trim((string) $adminReply) !== '' && $newReply !== $previousReply;

            if ($replyJustAddedOrChanged && $ticket->user) {
                PersistInboxThenPushNotifier::send(
                    $ticket->user,
                    new SupportTicketRepliedNotification($ticket)
                );
            }
        });

        $ticket->refresh();

        if ($panelActor instanceof Admin) {
            $this->audit->log(
                action: 'support_ticket.updated',
                auditable: $ticket,
                actor: $panelActor,
                metadata: [
                    'status' => $ticket->status instanceof SupportTicketStatus ? $ticket->status->value : (string) $ticket->status,
                    'had_reply_delta' => $adminReply !== null && trim((string) $adminReply) !== '',
                ],
            );
        }
    }

    public function applySuggestionAnswer(
        SupportSuggestion $suggestion,
        string $adminResponse,
        User $attributedMobileAdminUser,
    ): void {
        if ($suggestion->admin_response !== null && trim((string) $suggestion->admin_response) !== '') {
            return;
        }

        $trimmed = trim($adminResponse);
        if ($trimmed === '') {
            return;
        }

        DB::transaction(function () use ($suggestion, $attributedMobileAdminUser, $trimmed): void {
            $suggestion->admin_response = $trimmed;
            $suggestion->admin_user_id = $attributedMobileAdminUser->id;
            $suggestion->admin_responded_at = now();
            $suggestion->status = SupportSuggestionStatus::Answered;
            $suggestion->save();

            if ($suggestion->user) {
                PersistInboxThenPushNotifier::send(
                    $suggestion->user,
                    new SupportSuggestionRepliedNotification($suggestion)
                );
            }
        });
    }

    public function applySuggestionAnswerFromPanel(
        SupportSuggestion $suggestion,
        string $adminResponse,
        Admin $panelActor,
    ): void {
        if ($suggestion->admin_response !== null && trim((string) $suggestion->admin_response) !== '') {
            return;
        }

        $trimmed = trim($adminResponse);
        if ($trimmed === '') {
            return;
        }

        DB::transaction(function () use ($suggestion, $trimmed): void {
            $suggestion->admin_response = $trimmed;
            $suggestion->admin_responded_at = now();
            $suggestion->status = SupportSuggestionStatus::Answered;
            $suggestion->save();

            if ($suggestion->user) {
                PersistInboxThenPushNotifier::send(
                    $suggestion->user,
                    new SupportSuggestionRepliedNotification($suggestion)
                );
            }
        });

        $suggestion->refresh();

        $this->audit->log(
            action: 'support_suggestion.answered',
            auditable: $suggestion,
            actor: $panelActor,
        );
    }

    /** @deprecated Use {@see supportToolsDeepLinkPrefixStatic()} */
    public static function supportToolsDeepLinkPrefix(User $owner): string
    {
        return self::supportToolsDeepLinkPrefixStatic($owner);
    }

    public static function supportToolsDeepLinkPrefixStatic(User $owner): string
    {
        return match ($owner->user_type) {
            UserType::Artisan => '/(artisan)/tools',
            default => '/(user)/tools',
        };
    }
}
