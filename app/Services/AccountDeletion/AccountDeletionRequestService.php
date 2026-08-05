<?php

declare(strict_types=1);

namespace App\Services\AccountDeletion;

use App\Enums\AccountDeletionCancellationReason;
use App\Enums\AccountDeletionReason;
use App\Enums\AccountDeletionRequestStatus;
use App\Mail\AccountDeletionCancelledUser;
use App\Mail\AccountDeletionRequestedUser;
use App\Mail\AccountDeletionRequestSubmitted;
use App\Models\AccountDeletionRequest;
use App\Models\Admin;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Auth\TrustedDeviceService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

final class AccountDeletionRequestService
{
    public const PROCESSING_DAYS = 30;

    public function __construct(
        private AuditService $audit,
        private TrustedDeviceService $trustedDevices,
    ) {}

    /**
     * @param  array{phone: string, email?: ?string, reason: string, comments?: ?string, user_id?: ?int}  $data
     */
    public function submit(array $data, string $ipAddress): AccountDeletionRequest
    {
        $userId = $data['user_id'] ?? null;
        if ($userId === null) {
            $matched = User::query()->where('phone', $data['phone'])->value('id');
            $userId = $matched !== null ? (int) $matched : null;
        }

        $scheduledAt = now()->addDays(self::PROCESSING_DAYS);

        $request = AccountDeletionRequest::query()->create([
            'user_id' => $userId,
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'reason' => AccountDeletionReason::from($data['reason']),
            'comments' => $data['comments'] ?? null,
            'status' => AccountDeletionRequestStatus::Pending,
            'ip_address' => $ipAddress,
            'scheduled_deletion_at' => $scheduledAt,
        ]);

        $supportEmail = (string) config('marketing.account_deletion_support_email', 'support@iseowoapp.com');

        Mail::to($supportEmail)->send(new AccountDeletionRequestSubmitted($request));

        if ($request->email) {
            Mail::to($request->email)->send(new AccountDeletionRequestedUser($request));
        }

        $this->audit->log(
            action: 'account.deletion_requested',
            auditable: $request,
            metadata: [
                'phone' => $data['phone'],
                'reason' => $data['reason'],
                'user_id' => $userId,
                'ip_address' => $ipAddress,
            ],
        );

        return $request;
    }

    /**
     * @param  array{reason: string, comments?: ?string}  $data
     */
    public function submitForUser(User $user, array $data, string $ipAddress): AccountDeletionRequest
    {
        $this->assertNoPendingForUser($user);

        return $this->submit([
            'user_id' => $user->id,
            'phone' => (string) $user->phone,
            'email' => $user->email ? (string) $user->email : null,
            'reason' => $data['reason'],
            'comments' => $data['comments'] ?? null,
        ], $ipAddress);
    }

    public function findPendingForUser(User $user): ?AccountDeletionRequest
    {
        return AccountDeletionRequest::query()
            ->where('status', AccountDeletionRequestStatus::Pending)
            ->where(function ($q) use ($user): void {
                $q->where('user_id', $user->id)
                    ->orWhere('phone', (string) $user->phone);
            })
            ->orderByDesc('id')
            ->first();
    }

    /**
     * @return array<string, mixed>
     */
    public function statusPayloadForUser(User $user): array
    {
        $request = $this->findPendingForUser($user);
        if ($request === null) {
            return [
                'pending' => false,
                'processing_days' => self::PROCESSING_DAYS,
            ];
        }

        $scheduledAt = $request->scheduled_deletion_at ?? $request->created_at?->copy()->addDays(self::PROCESSING_DAYS);
        $daysRemaining = $scheduledAt !== null
            ? max(0, (int) now()->startOfDay()->diffInDays($scheduledAt->copy()->startOfDay(), false))
            : self::PROCESSING_DAYS;

        return [
            'pending' => true,
            'id' => $request->id,
            'status' => $request->status->value,
            'reason' => $request->reason->value,
            'reason_label' => $request->reason->label(),
            'comments' => $request->comments,
            'requested_at' => optional($request->created_at)->toIso8601String(),
            'scheduled_deletion_at' => optional($scheduledAt)->toIso8601String(),
            'days_remaining' => $daysRemaining,
            'can_cancel' => true,
            'processing_days' => self::PROCESSING_DAYS,
        ];
    }

    public function cancelForUser(User $user, AccountDeletionCancellationReason $reason): AccountDeletionRequest
    {
        $request = $this->findPendingForUser($user);
        if ($request === null) {
            throw ValidationException::withMessages([
                'status' => 'No pending deletion request found for this account.',
            ]);
        }

        $request->forceFill([
            'status' => AccountDeletionRequestStatus::Cancelled,
            'cancellation_reason' => $reason,
            'processed_at' => now(),
            'processed_by_admin_id' => null,
        ])->save();

        if ($request->email) {
            Mail::to($request->email)->send(new AccountDeletionCancelledUser($request));
        }

        $this->audit->log(
            action: 'account.deletion_cancelled_by_user',
            auditable: $request,
            actor: $user,
            metadata: [
                'phone' => $request->phone,
                'user_id' => $user->id,
                'cancellation_reason' => $reason->value,
            ],
        );

        return $request->fresh() ?? $request;
    }

    public function assertNoPendingForUser(User $user): void
    {
        $hasPending = AccountDeletionRequest::query()
            ->where(function ($q) use ($user): void {
                $q->where('user_id', $user->id)
                    ->orWhere('phone', (string) $user->phone);
            })
            ->where('status', AccountDeletionRequestStatus::Pending)
            ->exists();

        if ($hasPending) {
            throw ValidationException::withMessages([
                'reason' => 'A deletion request for this account is already pending. Our team will process it within 30 days.',
            ]);
        }
    }

    /**
     * @return LengthAwarePaginator<int, AccountDeletionRequest>
     */
    public function paginate(int $perPage, ?string $statusFilter): LengthAwarePaginator
    {
        $q = AccountDeletionRequest::query()
            ->with(['user:id,name,phone,email,deleted_at', 'processedByAdmin:id,name'])
            ->orderByDesc('created_at');

        if ($statusFilter !== null && $statusFilter !== '') {
            $q->where('status', $statusFilter);
        }

        return $q->paginate($perPage)->withQueryString();
    }

    public function process(AccountDeletionRequest $request, Admin $admin): AccountDeletionRequest
    {
        if ($request->status !== AccountDeletionRequestStatus::Pending) {
            throw ValidationException::withMessages([
                'status' => 'Only pending deletion requests can be processed.',
            ]);
        }

        return DB::transaction(function () use ($request, $admin): AccountDeletionRequest {
            $user = $this->resolveUser($request);

            if ($user !== null) {
                $this->permanentlyDeleteUserAccount($user, $admin, $request);
            }

            $request->forceFill([
                'status' => AccountDeletionRequestStatus::Processed,
                'processed_at' => now(),
                'processed_by_admin_id' => $admin->id,
                'user_id' => $user?->id ?? $request->user_id,
            ])->save();

            $this->audit->log(
                action: 'account.deletion_processed',
                auditable: $request,
                actor: $admin,
                metadata: [
                    'user_id' => $user?->id,
                    'phone' => $request->phone,
                    'user_found' => $user !== null,
                ],
            );

            return $request->fresh(['user', 'processedByAdmin']) ?? $request;
        });
    }

    public function cancel(AccountDeletionRequest $request, Admin $admin): AccountDeletionRequest
    {
        if ($request->status !== AccountDeletionRequestStatus::Pending) {
            throw ValidationException::withMessages([
                'status' => 'Only pending deletion requests can be cancelled.',
            ]);
        }

        $request->forceFill([
            'status' => AccountDeletionRequestStatus::Cancelled,
            'cancellation_reason' => AccountDeletionCancellationReason::AdminCancelled,
            'processed_at' => now(),
            'processed_by_admin_id' => $admin->id,
        ])->save();

        $this->audit->log(
            action: 'account.deletion_cancelled',
            auditable: $request,
            actor: $admin,
            metadata: [
                'phone' => $request->phone,
                'user_id' => $request->user_id,
                'cancellation_reason' => AccountDeletionCancellationReason::AdminCancelled->value,
            ],
        );

        return $request->fresh(['user', 'processedByAdmin']) ?? $request;
    }

    private function resolveUser(AccountDeletionRequest $request): ?User
    {
        if ($request->user_id) {
            $byId = User::withTrashed()->find($request->user_id);
            if ($byId !== null && $byId->deleted_at === null) {
                return $byId;
            }
            if ($byId !== null && $byId->deleted_at !== null) {
                return null;
            }
        }

        return User::query()->where('phone', $request->phone)->first();
    }

    private function permanentlyDeleteUserAccount(User $user, Admin $admin, AccountDeletionRequest $request): void
    {
        $originalPhone = (string) $user->phone;
        $originalEmail = $user->email;

        $suffix = $user->id.'_'.now()->format('YmdHis');
        $user->forceFill([
            'phone' => 'deleted_'.$suffix,
            'email' => 'deleted_'.$suffix.'@deleted.iseowo.local',
            'username' => null,
            'name' => 'Deleted User',
            'avatar' => null,
            'is_active' => false,
            'pin_hash' => null,
            'device_token' => null,
        ])->save();

        $user->tokens()->delete();
        $this->trustedDevices->revokeAllForUser($user, 'account_deletion');
        $user->delete();

        $this->audit->log(
            action: 'user.account_deleted',
            auditable: $user,
            actor: $admin,
            oldValues: [
                'phone' => $originalPhone,
                'email' => $originalEmail,
            ],
            newValues: [
                'deleted' => true,
                'deletion_request_id' => $request->id,
            ],
        );
    }
}
