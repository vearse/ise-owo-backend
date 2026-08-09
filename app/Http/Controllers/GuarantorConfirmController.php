<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Artisan\GuarantorContactService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class GuarantorConfirmController extends Controller
{
    public function __construct(
        private GuarantorContactService $contact,
    ) {}

    public function show(string $token): Response
    {
        $guarantor = $this->contact->findByPlainToken($token);

        if ($guarantor === null) {
            return Inertia::render('Guarantor/Confirm', [
                'valid' => false,
                'error' => 'This confirmation link is invalid or has already been used.',
                'token' => $token,
                'payload' => null,
            ]);
        }

        if (
            $guarantor->confirm_token_expires_at === null
            || $guarantor->confirm_token_expires_at->isPast()
        ) {
            return Inertia::render('Guarantor/Confirm', [
                'valid' => false,
                'error' => 'This confirmation link has expired. Ask the artisan to resend it.',
                'token' => $token,
                'payload' => null,
            ]);
        }

        $artisan = $guarantor->artisanProfile?->user;

        return Inertia::render('Guarantor/Confirm', [
            'valid' => true,
            'error' => null,
            'token' => $token,
            'payload' => [
                'guarantor_first_name' => $guarantor->first_name,
                'artisan_first_name' => $artisan?->name ? explode(' ', trim($artisan->name))[0] : 'An artisan',
                'guarantor_type_label' => $guarantor->guarantor_type->label(),
                'expires_at' => $guarantor->confirm_token_expires_at?->toIso8601String(),
            ],
        ]);
    }

    public function store(Request $request, string $token): RedirectResponse|Response
    {
        $data = $request->validate([
            'knows_artisan' => ['required', 'boolean'],
            'agrees_to_guarantee' => ['required', 'boolean'],
            'details_correct' => ['required', 'boolean'],
            'note' => ['nullable', 'string', 'max:500'],
            'decline' => ['sometimes', 'boolean'],
        ]);

        try {
            if (! empty($data['decline'])) {
                $this->contact->decline($token, $data['note'] ?? null, $request->ip());
            } else {
                $this->contact->confirm($token, [
                    'knows_artisan' => (bool) $data['knows_artisan'],
                    'agrees_to_guarantee' => (bool) $data['agrees_to_guarantee'],
                    'details_correct' => (bool) $data['details_correct'],
                    'note' => $data['note'] ?? null,
                ], $request->ip());
            }
        } catch (ValidationException $e) {
            return Inertia::render('Guarantor/Confirm', [
                'valid' => false,
                'error' => collect($e->errors())->flatten()->first() ?? 'Unable to submit.',
                'token' => $token,
                'payload' => null,
            ]);
        }

        return Inertia::render('Guarantor/ConfirmResult', [
            'success' => true,
            'declined' => ! empty($data['decline']) || ! (
                ($data['knows_artisan'] ?? false)
                && ($data['agrees_to_guarantee'] ?? false)
                && ($data['details_correct'] ?? false)
            ),
        ]);
    }
}
