<?php

namespace App\Models;

use App\Support\ApiUserFormatter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobMedia extends Model
{
    protected $fillable = [
        'job_id', 'disk', 'path', 'mime', 'size', 'sort_order',
    ];

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class, 'job_id');
    }

    public function url(): string
    {
        return ApiUserFormatter::publicJobMediaUrl($this->path, $this->disk) ?? '';
    }
}
