<?php

namespace App\Services\Support;

use App\Enums\SupportSuggestionStatus;
use App\Enums\SupportTicketStatus;
use App\Enums\UserType;
use App\Models\SupportSuggestion;
use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\Support\SupportSuggestionRepliedNotification;
use App\Notifications\Support\SupportTicketRepliedNotification;
use Illuminate\Support\Facades\DB;

class AdminSupportReplyService
{
    public function updateTicket(SupportTicket $ticket, User $admin, ?string $adminReply, ?SupportTicketStatus $status): void
    {
        $previousReply = trim((string) $ticket->admin_reply);

        DB::transaction(function () use ($ticket, $admin, $adminReply, $status, $previousReply): void {
            if ($adminReply !== null) {
                $trimmed = trim($adminReply);
                if ($trimmed !== '') {
                    $ticket->admin_reply = $trimmed;
                    $ticket->admin_user_id = $admin->id;
                    $ticket->admin_replied_at = now();
                }
            }

            if ($status !== null) {
                $ticket->status = $status;
            }

            $ticket->save();

            $newReply = trim((string) $ticket->admin_reply);
            $replyJustAddedOrChanged = $adminReply !== null && trim((string) $adminReply) !== '' && $newReply !== $previousReply;

            if ($replyJustAddedOrChanged && $ticket->user) {
                $ticket->user->notify(new SupportTicketRepliedNotification($ticket));
            }
        });
    }

    public function replySuggestion(SupportSuggestion $suggestion, User $admin, string $adminResponse): void
    {
        if ($suggestion->admin_response !== null && trim((string) $suggestion->admin_response) !== '') {
            return;
        }

        $trimmed = trim($adminResponse);
        if ($trimmed === '') {
            return;
        }

        DB::transaction(function () use ($suggestion, $admin, $trimmed): void {
            $suggestion->admin_response = $trimmed;
            $suggestion->admin_user_id = $admin->id;
            $suggestion->admin_responded_at = now();
            $suggestion->status = SupportSuggestionStatus::Answered;
            $suggestion->save();

            if ($suggestion->user) {
                $suggestion->user->notify(new SupportSuggestionRepliedNotification($suggestion));
            }
        });
    }

    public static function supportToolsDeepLinkPrefix(User $owner): string
    {
        return match ($owner->user_type) {
            UserType::Artisan => '/(artisan)/tools',
            default => '/(user)/tools',
        };
    }
}
