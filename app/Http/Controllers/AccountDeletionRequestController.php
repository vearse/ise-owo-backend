<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AccountDeletionReason;
use App\Http\Requests\StoreAccountDeletionRequest;
use App\Services\AccountDeletion\AccountDeletionRequestService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

final class AccountDeletionRequestController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('DeleteAccount', [
            'reasons' => array_map(
                static fn (AccountDeletionReason $reason): array => [
                    'value' => $reason->value,
                    'label' => $reason->label(),
                ],
                AccountDeletionReason::cases(),
            ),
            'supportEmail' => (string) config('marketing.account_deletion_support_email', 'support@iseowoapp.com'),
        ]);
    }

    public function store(
        StoreAccountDeletionRequest $request,
        AccountDeletionRequestService $service,
    ): RedirectResponse {
        /** Honeypot — bots that fill hidden fields get a fake success response. */
        if ($request->filled('company')) {
            return redirect()
                ->route('delete-account.show')
                ->with(
                    'success',
                    'Your request has been received. Your account will be deleted within 30 days.',
                );
        }

        $service->submit(
            $request->safe()->only(['phone', 'email', 'reason', 'comments']),
            (string) $request->ip(),
        );

        return redirect()
            ->route('delete-account.show')
            ->with(
                'success',
                'Your request has been received. Your account will be deleted within 30 days.',
            );
    }
}
