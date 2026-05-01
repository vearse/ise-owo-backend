<?php

namespace App\Models;

use App\Enums\SupportSuggestionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupportSuggestion extends Model
{
    protected $fillable = [
        'uuid',
        'user_id',
        'topic',
        'subject',
        'message',
        'status',
        'admin_response',
        'admin_user_id',
        'admin_responded_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => SupportSuggestionStatus::class,
            'admin_responded_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (SupportSuggestion $suggestion): void {
            if (empty($suggestion->uuid)) {
                $suggestion->uuid = (string) \Illuminate\Support\Str::uuid();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function adminUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_user_id');
    }
}
