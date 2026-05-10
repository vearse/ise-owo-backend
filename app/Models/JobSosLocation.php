<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobSosLocation extends Model
{
    protected $fillable = [
        'job_sos_alert_id',
        'latitude',
        'longitude',
        'accuracy',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'recorded_at' => 'datetime',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'accuracy' => 'decimal:4',
        ];
    }

    public function alert(): BelongsTo
    {
        return $this->belongsTo(JobSosAlert::class, 'job_sos_alert_id');
    }
}
