<?php

declare(strict_types=1);

namespace App\Services\AccountDeletion;

use App\Enums\AccountDeletionReason;
use App\Enums\AccountDeletionRequestStatus;
use App\Mail\AccountDeletionRequestSubmitted;
use App\Models\AccountDeletionRequest;
use Illuminate\Support\Facades\Mail;

final class AccountDeletionRequestService
{
    /**
     * @param  array{phone: string, email?: ?string, reason: string, comments?: ?string}  $data
     */
    public function submit(array $data, string $ipAddress): AccountDeletionRequest
    {
        $request = AccountDeletionRequest::query()->create([
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'reason' => AccountDeletionReason::from($data['reason']),
            'comments' => $data['comments'] ?? null,
            'status' => AccountDeletionRequestStatus::Pending,
            'ip_address' => $ipAddress,
        ]);

        $supportEmail = (string) config('marketing.account_deletion_support_email', 'support@iseowo.com');

        Mail::to($supportEmail)->send(new AccountDeletionRequestSubmitted($request));

        return $request;
    }
}
