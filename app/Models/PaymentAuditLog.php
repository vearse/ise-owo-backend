<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class PaymentAuditLog extends Model
{
    public $timestamps = true;

    protected $fillable = [
        'action',
        'subject_type',
        'subject_id',
        'user_actor_id',
        'admin_actor_id',
        'payload',
        'payload_hash',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
        ];
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function userActor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_actor_id');
    }

    public function adminActor(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'admin_actor_id');
    }

    /** @deprecated Prefer userActor() or adminActor(). */
    public function actor(): BelongsTo
    {
        return $this->adminActor();
    }
}
