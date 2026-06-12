<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerBundleItem extends Model
{
    protected $fillable = [
        'customer_bundle_id',
        'service_id',
        'source_collection_item_id',
        'is_enabled',
        'step_order',
        'scheduled_date',
        'scheduled_time',
        'quantity',
        'budget_min',
        'budget_max',
        'job_id',
        'removed_at',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'scheduled_date' => 'date',
            'budget_min' => 'decimal:2',
            'budget_max' => 'decimal:2',
            'removed_at' => 'datetime',
        ];
    }

    public function customerBundle(): BelongsTo
    {
        return $this->belongsTo(CustomerBundle::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function sourceCollectionItem(): BelongsTo
    {
        return $this->belongsTo(ServiceCollectionItem::class, 'source_collection_item_id');
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }
}
