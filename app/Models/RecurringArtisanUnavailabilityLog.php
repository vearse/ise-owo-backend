<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecurringArtisanUnavailabilityLog extends Model
{
    protected $fillable = [
        'recurring_plan_id',
        'recurring_occurrence_id',
        'artisan_id',
        'action_type',
        'actor_user_id',
        'marked_at',
    ];

    protected function casts(): array
    {
        return [
            'marked_at' => 'datetime',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(RecurringPlan::class, 'recurring_plan_id');
    }

    public function occurrence(): BelongsTo
    {
        return $this->belongsTo(RecurringOccurrence::class, 'recurring_occurrence_id');
    }

    public function artisan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'artisan_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
