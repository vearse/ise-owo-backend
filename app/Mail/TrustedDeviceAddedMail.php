<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

final class TrustedDeviceAddedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $deviceLabel,
        public string $platform,
        public string $trustedAt,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'A device was added to your trusted list',
        );
    }

    public function content(): Content
    {
        return new Content(
            html: 'mail.trusted-device-added',
            text: 'mail.trusted-device-added-text',
            with: [
                'deviceLabel' => $this->deviceLabel,
                'platform' => $this->platform,
                'trustedAt' => $this->trustedAt,
            ],
        );
    }
}
