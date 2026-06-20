<?php

namespace App\Models;

use App\Enums\CustomerBundleStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class CustomerBundle extends Model
{
    protected $fillable = [
        'uuid',
        'customer_id',
        'service_collection_id',
        'collection_tier_id',
        'user_location_id',
        'name',
        'description',
        'status',
        'event_scheduled_date',
        'event_scheduled_time',
        'managed_by_platform',
        'enable_customer_tracking',
        'internal_notes',
        'customer_marked_complete_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => CustomerBundleStatus::class,
            'event_scheduled_date' => 'date',
            'managed_by_platform' => 'boolean',
            'enable_customer_tracking' => 'boolean',
            'customer_marked_complete_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (CustomerBundle $bundle): void {
            if (empty($bundle->uuid)) {
                $bundle->uuid = (string) Str::uuid();
            }
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function serviceCollection(): BelongsTo
    {
        return $this->belongsTo(ServiceCollection::class);
    }

    public function collectionTier(): BelongsTo
    {
        return $this->belongsTo(CollectionTier::class, 'collection_tier_id');
    }

    public function userLocation(): BelongsTo
    {
        return $this->belongsTo(UserLocation::class, 'user_location_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(CustomerBundleItem::class)->orderBy('step_order');
    }

    public function enabledItems(): HasMany
    {
        return $this->hasMany(CustomerBundleItem::class)
            ->where('is_enabled', true)
            ->whereNull('removed_at')
            ->orderBy('step_order');
    }

    public function jobs(): HasMany
    {
        return $this->hasMany(Job::class);
    }
}
