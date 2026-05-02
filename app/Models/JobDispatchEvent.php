<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\JobDispatchEventSource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobDispatchEvent extends Model
{
    protected $fillable = [
        'job_id', 'admin_id', 'artisan_user_id', 'source', 'payload',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'source' => JobDispatchEventSource::class,
        ];
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    public function artisanUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'artisan_user_id');
    }
}
