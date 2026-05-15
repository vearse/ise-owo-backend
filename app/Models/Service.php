<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    protected $fillable = [
        'service_category_id', 'name', 'slug', 'description', 'icon', 'price', 'sort_order', 'is_active', 'avg_hours',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
            'avg_hours' => 'decimal:2',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    public function packages(): HasMany
    {
        return $this->hasMany(ServicePackage::class);
    }

    public function tools()
    {
        return $this->belongsToMany(Tool::class, 'service_tools')
            ->withPivot('is_required', 'is_recommended', 'priority')
            ->withTimestamps();
    }

    /**
     * Active catalog offerings from approved artisan profiles (discoverability parity with public artisan search).
     *
     * @return HasMany<ArtisanService, $this>
     */
    public function approvedActiveArtisanServices(): HasMany
    {
        return $this->hasMany(ArtisanService::class, 'service_id')
            ->where('artisan_services.status', 'active')
            ->where('artisan_services.is_hidden_from_customers', false)
            ->whereHas('artisanProfile', function ($q): void {
                $q->where('profile_status', 'approved');
            });
    }
}
