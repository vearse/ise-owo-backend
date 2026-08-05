<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\AccountDeletionRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

final class AccountDeletionCancelledUser extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly AccountDeletionRequest $deletionRequest,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your Ise Owo account deletion request was cancelled',
        );
    }

    public function content(): Content
    {
        return new Content(
            html: 'mail.account-deletion-cancelled-user',
            text: 'mail.account-deletion-cancelled-user-text',
        );
    }
}
