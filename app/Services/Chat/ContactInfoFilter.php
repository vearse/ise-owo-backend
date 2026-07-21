<?php

declare(strict_types=1);

namespace App\Services\Chat;

/**
 * Blocks off-platform contact sharing in pre-booking messages.
 */
final class ContactInfoFilter
{
    public const CODE_PHONE = 'phone';

    public const CODE_EMAIL = 'email';

    public const CODE_WHATSAPP = 'whatsapp';

    public const CODE_SOCIAL = 'social';

    public const CODE_KEYWORD = 'keyword';

    public const CODE_PATTERN = 'pattern';

    public const USER_MESSAGE = "Sharing contact details isn't allowed before booking — this protects both of you.";

    /**
     * @return list<string> Reason codes; empty if allowed.
     */
    public function blockedReasons(string $body): array
    {
        $text = trim($body);
        if ($text === '') {
            return [];
        }

        $reasons = [];

        if ($this->containsPhone($text)) {
            $reasons[] = self::CODE_PHONE;
        }

        if ($this->containsEmail($text)) {
            $reasons[] = self::CODE_EMAIL;
        }

        if (preg_match('/\b(whats\s*app|wa\.me|w\.me)\b/i', $text) === 1) {
            $reasons[] = self::CODE_WHATSAPP;
        }

        if (preg_match('/(@[\w.]{3,})|\b(telegram|instagram|tiktok|facebook)\b/i', $text) === 1) {
            $reasons[] = self::CODE_SOCIAL;
        }

        /** @var list<string> $patterns */
        $patterns = config('pre_booking_chat.contact_block_patterns', []);
        foreach ($patterns as $pattern) {
            if (@preg_match($pattern, '') === false) {
                continue;
            }
            if (preg_match($pattern, $text) === 1) {
                $reasons[] = self::CODE_PATTERN;
                break;
            }
        }

        /** @var list<string> $keywords */
        $keywords = config('pre_booking_chat.contact_block_keywords', []);
        $lower = mb_strtolower($text);
        foreach ($keywords as $keyword) {
            $needle = mb_strtolower(trim((string) $keyword));
            if ($needle !== '' && str_contains($lower, $needle)) {
                $reasons[] = self::CODE_KEYWORD;
                break;
            }
        }

        return array_values(array_unique($reasons));
    }

    public function isBlocked(string $body): bool
    {
        return $this->blockedReasons($body) !== [];
    }

    private function containsEmail(string $text): bool
    {
        return preg_match('/[a-z0-9._%+\-]+@[a-z0-9.\-]+\.[a-z]{2,}/i', $text) === 1;
    }

    private function containsPhone(string $text): bool
    {
        $normalized = preg_replace('/[\s\-().]/', '', $text) ?? $text;

        // Local NG: 070/080/081/090/091… + 8 more digits (11 total)
        if (preg_match('/(?:^|[^\d])(0(?:70|80|81|90|91)\d{8})(?:[^\d]|$)/', $normalized) === 1) {
            return true;
        }

        // +234 / 234 country code forms
        if (preg_match('/(?:^|[^\d])(\+?234(?:70|80|81|90|91)\d{8})(?:[^\d]|$)/', $normalized) === 1) {
            return true;
        }

        // Spaced local like 0803 123 4567 already covered after strip; also catch digit runs of 11 starting 0
        if (preg_match('/(?:^|[^\d])(0[789]0\d{8})(?:[^\d]|$)/', $normalized) === 1) {
            return true;
        }

        return false;
    }
}
