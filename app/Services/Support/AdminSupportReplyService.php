<?php

declare(strict_types=1);

namespace App\Services\Support;

use App\Models\SupportSuggestion;
use App\Models\SupportTicket;
use App\Models\User;

/**
 * @deprecated Prefer injecting {@see SupportTicketAdminService} directly
 */
final class AdminSupportReplyService
{
    public function __construct(
        private readonly SupportTicketAdminService $supportTickets,
    ) {}

    /** @deprecated */
    public static function supportToolsDeepLinkPrefix(User $owner): string
    {
        return SupportTicketAdminService::supportToolsDeepLinkPrefixStatic($owner);
    }

    public function updateTicket(SupportTicket $ticket, User $admin, ?string $adminReply, ?\App\Enums\SupportTicketStatus $status): void
    {
        $this->supportTickets->applyTicketUpdates($ticket, $adminReply, $status, $admin, null);
    }

    public function replySuggestion(SupportSuggestion $suggestion, User $admin, string $adminResponse): void
    {
        $this->supportTickets->applySuggestionAnswer($suggestion, $adminResponse, $admin);
    }
}
