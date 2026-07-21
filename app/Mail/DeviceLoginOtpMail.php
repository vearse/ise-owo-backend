<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

final class DeviceLoginOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $code,
        public int $ttlSeconds,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your Ise Owo login code',
        );
    }

    public function content(): Content
    {
        $mins = max(1, (int) ceil($this->ttlSeconds / 60));
        $minuteLabel = $mins === 1 ? 'minute' : 'minutes';

        return new Content(
            html: 'mail.device-login-otp',
            text: 'mail.device-login-otp-text',
            with: [
                'code' => $this->code,
                'minutes' => $mins,
                'minuteLabel' => $minuteLabel,
            ],
        );
    }
}
