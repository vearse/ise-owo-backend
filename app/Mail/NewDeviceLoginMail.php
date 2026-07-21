<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

final class NewDeviceLoginMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $deviceLabel,
        public string $platform,
        public string $signedInAt,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'New sign-in to your Ise Owo account',
        );
    }

    public function content(): Content
    {
        return new Content(
            html: 'mail.new-device-login',
            text: 'mail.new-device-login-text',
            with: [
                'deviceLabel' => $this->deviceLabel,
                'platform' => $this->platform,
                'signedInAt' => $this->signedInAt,
            ],
        );
    }
}
