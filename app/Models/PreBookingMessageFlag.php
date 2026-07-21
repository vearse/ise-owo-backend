<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PreBookingMessageFlag extends Model
{
    protected $fillable = [
        'pre_booking_inquiry_id',
        'user_id',
        'reason_codes',
        'body_hash',
        'body_snippet',
    ];

    protected function casts(): array
    {
        return [
            'reason_codes' => 'array',
        ];
    }

    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(PreBookingInquiry::class, 'pre_booking_inquiry_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
