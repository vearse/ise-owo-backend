<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\PreBooking\PreBookingInquiryService;
use Illuminate\Console\Command;

class PreBookingExpiryNudgeCommand extends Command
{
    protected $signature = 'pre-booking:expiry-nudge';

    protected $description = 'Notify customers when a pre-booking inquiry is nearing expiry';

    public function handle(PreBookingInquiryService $inquiries): int
    {
        $count = $inquiries->sendExpiryNudges();
        $this->info("Sent {$count} pre-booking expiry nudge".($count === 1 ? '' : 's').'.');

        return self::SUCCESS;
    }
}
