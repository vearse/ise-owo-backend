<?php

namespace App\Models;

use App\Enums\ArtisanToolStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class ArtisanTool extends Model
{
    /** @use HasFactory<\Database\Factories\ArtisanToolFactory> */
    use HasFactory;

    protected $fillable = [
        'artisan_profile_id',
        'tool_id',
        'name',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => ArtisanToolStatus::class,
        ];
    }

    public function artisanProfile(): BelongsTo
    {
        return $this->belongsTo(ArtisanProfile::class, 'artisan_profile_id');
    }

    public function tool(): BelongsTo
    {
        return $this->belongsTo(Tool::class);
    }

    public function plans(): MorphMany
    {
        return $this->morphMany(Plan::class, 'remindable');
    }
}
