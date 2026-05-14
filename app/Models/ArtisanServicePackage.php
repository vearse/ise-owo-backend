<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArtisanServicePackage extends Model
{
    use HasFactory;

    protected $table = 'artisan_service_packages';

    protected $fillable = [
        'artisan_service_id',
        'name',
        'label',
        'description',
        'price',
        'estimated_hours',
        'requires_materials',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'estimated_hours' => 'decimal:2',
        'requires_materials' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function artisanService(): BelongsTo
    {
        return $this->belongsTo(ArtisanService::class, 'artisan_service_id');
    }
}
