<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\PreBooking\PreBookingInquiryService;
use Illuminate\Console\Command;

class ExpireStalePreBookingInquiriesCommand extends Command
{
    protected $signature = 'pre-booking:expire-stale';

    protected $description = 'Mark pre-booking inquiries past expires_at as expired';

    public function handle(PreBookingInquiryService $inquiries): int
    {
        $count = $inquiries->expireStale();
        $this->info("Expired {$count} pre-booking inquir".($count === 1 ? 'y' : 'ies').'.');

        return self::SUCCESS;
    }
}
