<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\ArtisanGuarantor;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

final class GuarantorConfirmRequestMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly ArtisanGuarantor $guarantor,
        public readonly string $confirmUrl,
    ) {}

    public function envelope(): Envelope
    {
        $name = $this->guarantor->artisanProfile?->user?->name ?? 'An artisan';

        return new Envelope(
            subject: "{$name} listed you as a guarantor on Ise Owo",
        );
    }

    public function content(): Content
    {
        return new Content(
            html: 'mail.guarantor-confirm-request',
            text: 'mail.guarantor-confirm-request-text',
        );
    }
}
