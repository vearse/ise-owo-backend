<?php

declare(strict_types=1);

return [
    'enabled' => (bool) env('PRE_BOOKING_CHAT_ENABLED', true),

    'max_customer_exchanges' => (int) env('PRE_BOOKING_MAX_CUSTOMER_EXCHANGES', 3),

    'inactivity_hours' => (int) env('PRE_BOOKING_INACTIVITY_HOURS', 72),

    'expiry_nudge_hours_before' => (int) env('PRE_BOOKING_EXPIRY_NUDGE_HOURS_BEFORE', 12),

    'max_open_inquiries_per_customer' => (int) env('PRE_BOOKING_MAX_OPEN_PER_CUSTOMER', 5),

    /**
     * Regex patterns matched case-insensitively against message body.
     * Keep light — ContactInfoFilter also applies built-in NG phone / email checks.
     *
     * @var list<string>
     */
    'contact_block_patterns' => [
        '/\bwhats\s*app\b/i',
        '/\bwa\.me\b/i',
        '/\bdm\s+me\b/i',
        '/\bcall\s+me\b/i',
        '/\btext\s+me\b/i',
        '/\bpay\s+me\s+directly\b/i',
        '/\bsend\s+momo\b/i',
        '/\btransfer\s+to\b/i',
        '/\boutside\s+the\s+app\b/i',
        '/\bfollow\s+me\s+on\b/i',
        '/\btelegram\b/i',
        '/\binstagram\b/i',
        '/@[\w.]{3,}/',
        '/zero\s*eight\s*zero/i',
        '/oh\s*eight\s*oh/i',
    ],

    /**
     * Keywords that contribute to a soft block when combined with digit runs.
     *
     * @var list<string>
     */
    'contact_block_keywords' => [
        'whatsapp',
        'wa.me',
        'call me',
        'dm me',
        'pay me directly',
        'send momo',
        'transfer to',
        'outside the app',
        'my number',
        'phone number',
    ],
];
