<?php

declare(strict_types=1);

namespace App\Services\AccountDeletion;

use App\Enums\AccountDeletionReason;
use App\Enums\AccountDeletionRequestStatus;
use App\Mail\AccountDeletionRequestSubmitted;
use App\Models\AccountDeletionRequest;
use App\Services\Audit\AuditService;
use Illuminate\Support\Facades\Mail;

final class AccountDeletionRequestService
{
    public function __construct(
        private AuditService $audit,
    ) {}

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

        $supportEmail = (string) config('marketing.account_deletion_support_email', 'support@iseowoapp.com');

        Mail::to($supportEmail)->send(new AccountDeletionRequestSubmitted($request));

        $this->audit->log(
            action: 'account.deletion_requested',
            auditable: $request,
            metadata: [
                'phone' => $data['phone'],
                'reason' => $data['reason'],
                'ip_address' => $ipAddress,
            ],
        );

        return $request;
    }
}
