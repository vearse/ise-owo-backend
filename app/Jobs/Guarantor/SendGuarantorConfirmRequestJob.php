<?php

declare(strict_types=1);

namespace App\Jobs\Guarantor;

use App\Models\ArtisanGuarantor;
use App\Services\Artisan\GuarantorContactService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class SendGuarantorConfirmRequestJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $guarantorId) {}

    public function handle(GuarantorContactService $contact): void
    {
        if (! (bool) config('guarantors.self_confirm_enabled', true)) {
            return;
        }

        $guarantor = ArtisanGuarantor::query()->find($this->guarantorId);
        if ($guarantor === null) {
            return;
        }

        $contact->issueAndSend($guarantor);
    }
}
