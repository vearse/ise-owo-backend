<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

final class PinResetOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $code,
        public int $ttlMinutes = 15,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your Ise Owo PIN reset code',
        );
    }

    public function content(): Content
    {
        $mins = max(1, $this->ttlMinutes);
        $minuteLabel = $mins === 1 ? 'minute' : 'minutes';

        return new Content(
            html: 'mail.pin-reset-otp',
            text: 'mail.pin-reset-otp-text',
            with: [
                'code' => $this->code,
                'minutes' => $mins,
                'minuteLabel' => $minuteLabel,
            ],
        );
    }
}
