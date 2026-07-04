<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Chat\ConversationService;
use Illuminate\Console\Command;

final class CloseExpiredChatConversationsCommand extends Command
{
    protected $signature = 'chat:close-expired-wind-downs';

    protected $description = 'Close job chats whose post-completion wind-down window has elapsed';

    public function handle(ConversationService $conversations): int
    {
        $conversations->closeExpiredWindDowns();

        $this->info('Expired chat wind-downs processed.');

        return self::SUCCESS;
    }
}
