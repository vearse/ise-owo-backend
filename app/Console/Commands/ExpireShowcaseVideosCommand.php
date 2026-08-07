<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Showcase\ShowcaseExpireService;
use Illuminate\Console\Command;

final class ExpireShowcaseVideosCommand extends Command
{
    protected $signature = 'showcase:expire-due';

    protected $description = 'Move expired active showcase videos into portfolio status';

    public function handle(ShowcaseExpireService $expire): int
    {
        $count = $expire->expireDue();
        $this->info("Expired {$count} showcase video(s).");

        return self::SUCCESS;
    }
}
