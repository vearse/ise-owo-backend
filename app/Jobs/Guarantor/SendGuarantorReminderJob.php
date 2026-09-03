<?php

declare(strict_types=1);

namespace App\Jobs\Guarantor;

use App\Enums\ArtisanGuarantorStatus;
use App\Models\ArtisanGuarantor;
use App\Services\Artisan\GuarantorContactService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class SendGuarantorReminderJob implements ShouldQueue
{
    use Queueable;

    public function handle(GuarantorContactService $contact): void
    {
        if (! (bool) config('guarantors.self_confirm_enabled', false)) {
            return;
        }

        $hours = max(1, (int) config('guarantors.reminder_after_hours', 48));
        $cutoff = now()->subHours($hours);

        ArtisanGuarantor::query()
            ->where('status', ArtisanGuarantorStatus::AwaitingGuarantor)
            ->whereNull('replaced_by_id')
            ->whereNull('guarantor_confirmed_at')
            ->whereNull('reminder_sent_at')
            ->where('contacted_at', '<=', $cutoff)
            ->orderBy('id')
            ->limit(100)
            ->get()
            ->each(function (ArtisanGuarantor $guarantor) use ($contact): void {
                $token = $contact->issueToken($guarantor);
                $contact->sendConfirmRequest($guarantor, $token);
                $guarantor->forceFill(['reminder_sent_at' => now()])->save();
            });
    }
}
