<?php

declare(strict_types=1);

namespace App\Services\Artisan;

use App\Enums\ArtisanGuarantorStatus;
use App\Mail\GuarantorConfirmRequestMail;
use App\Models\ArtisanGuarantor;
use App\Services\Audit\AuditService;
use App\Services\Sms\SmsMessageContext;
use App\Services\Sms\SmsService;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class GuarantorContactService
{
    public function __construct(
        private SmsService $sms,
        private AuditService $audit,
    ) {}

    /**
     * Issue a new confirm token, persist hash, and notify the guarantor.
     *
     * @return string Plain token (only available at issue time)
     */
    public function issueAndSend(ArtisanGuarantor $guarantor): string
    {
        $token = $this->issueToken($guarantor);
        $this->sendConfirmRequest($guarantor, $token);

        return $token;
    }

    public function issueToken(ArtisanGuarantor $guarantor): string
    {
        $token = Str::random(48);
        $ttlHours = max(1, (int) config('guarantors.token_ttl_hours', 72));

        $guarantor->forceFill([
            'confirm_token_hash' => hash('sha256', $token),
            'confirm_token_expires_at' => now()->addHours($ttlHours),
            'contacted_at' => now(),
        ])->save();

        $this->audit->logSystem(
            action: 'guarantor.contacted',
            auditable: $guarantor,
            metadata: ['channel' => 'token_issued'],
        );

        return $token;
    }

    public function sendConfirmRequest(ArtisanGuarantor $guarantor, string $plainToken): void
    {
        $url = url('/guarantors/confirm/'.$plainToken);
        $artisanName = $guarantor->artisanProfile?->user?->name
            ?? $guarantor->artisanProfile?->brand_name
            ?? 'an Ise Owo artisan';

        $message = "Ise Owo: {$artisanName} listed you as a guarantor. Confirm here (expires soon): {$url}";

        try {
            $this->sms->sendMessage(new SmsMessageContext($guarantor->phone_e164, $message));
        } catch (\Throwable $e) {
            report($e);
        }

        if ($guarantor->email) {
            try {
                Mail::to($guarantor->email)->queue(new GuarantorConfirmRequestMail($guarantor, $url));
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    public function findByPlainToken(string $token): ?ArtisanGuarantor
    {
        $hash = hash('sha256', $token);

        return ArtisanGuarantor::query()
            ->where('confirm_token_hash', $hash)
            ->whereNull('replaced_by_id')
            ->first();
    }

    /**
     * @param  array{knows_artisan: bool, agrees_to_guarantee: bool, details_correct: bool, note?: string|null}  $response
     */
    public function confirm(string $token, array $response, ?string $ip = null): ArtisanGuarantor
    {
        $this->assertRateLimit($token, $ip);

        $guarantor = $this->findByPlainToken($token);
        if ($guarantor === null) {
            throw ValidationException::withMessages([
                'token' => ['This confirmation link is invalid.'],
            ]);
        }

        if (
            $guarantor->confirm_token_expires_at === null
            || $guarantor->confirm_token_expires_at->isPast()
        ) {
            throw ValidationException::withMessages([
                'token' => ['This confirmation link has expired. Ask the artisan to resend it.'],
            ]);
        }

        if ($guarantor->status === ArtisanGuarantorStatus::Approved) {
            throw ValidationException::withMessages([
                'token' => ['This guarantor has already been approved.'],
            ]);
        }

        if ($guarantor->guarantor_confirmed_at !== null && ! $guarantor->guarantor_declined) {
            throw ValidationException::withMessages([
                'token' => ['You have already submitted a response for this request.'],
            ]);
        }

        $knows = (bool) ($response['knows_artisan'] ?? false);
        $agrees = (bool) ($response['agrees_to_guarantee'] ?? false);
        $correct = (bool) ($response['details_correct'] ?? false);
        $declined = ! ($knows && $agrees && $correct);

        $guarantor->forceFill([
            'guarantor_confirmed_at' => now(),
            'guarantor_declined' => $declined,
            'guarantor_response' => [
                'knows_artisan' => $knows,
                'agrees_to_guarantee' => $agrees,
                'details_correct' => $correct,
                'note' => isset($response['note']) ? trim((string) $response['note']) ?: null : null,
                'ip' => $ip,
            ],
            'status' => ArtisanGuarantorStatus::PendingReview,
            'confirm_token_hash' => null,
            'confirm_token_expires_at' => null,
        ])->save();

        $this->audit->logSystem(
            action: 'guarantor.confirmed',
            auditable: $guarantor,
            metadata: [
                'declined' => $declined,
                'response' => $guarantor->guarantor_response,
            ],
        );

        return $guarantor->fresh(['artisanProfile.user']);
    }

    public function decline(string $token, ?string $note = null, ?string $ip = null): ArtisanGuarantor
    {
        return $this->confirm($token, [
            'knows_artisan' => false,
            'agrees_to_guarantee' => false,
            'details_correct' => false,
            'note' => $note,
        ], $ip);
    }

    private function assertRateLimit(string $token, ?string $ip): void
    {
        $key = 'guarantor-confirm:'.hash('sha256', $token.'|'.($ip ?? 'unknown'));
        if (RateLimiter::tooManyAttempts($key, 10)) {
            throw ValidationException::withMessages([
                'token' => ['Too many attempts. Please try again later.'],
            ]);
        }
        RateLimiter::hit($key, 3600);
    }
}
