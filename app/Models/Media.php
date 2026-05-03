<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

class Media extends Model
{
    protected $fillable = [
        'uuid',
        'uploaded_by',
        'context',
        'public_id',
        'secure_url',
        'resource_type',
        'format',
        'bytes',
        'subject_type',
        'subject_id',
    ];

    protected static function booted(): void
    {
        static::creating(static function (Media $m): void {
            if ($m->uuid === null || $m->uuid === '') {
                $m->uuid = Str::uuid()->toString();
            }
        });
    }

    /** @phpstan-return array<string, string> */
    protected function casts(): array
    {
        return [];
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
