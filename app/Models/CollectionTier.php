<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CollectionTier extends Model
{
    protected $fillable = [
        'service_collection_id',
        'name',
        'description',
        'price',
        'estimated_hours',
        'requires_materials',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'estimated_hours' => 'decimal:2',
            'requires_materials' => 'boolean',
        ];
    }

    public function serviceCollection(): BelongsTo
    {
        return $this->belongsTo(ServiceCollection::class);
    }
}
