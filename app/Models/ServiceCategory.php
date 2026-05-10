<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ServiceCategory extends Model
{
    protected $fillable = [
        'name', 'slug', 'description', 'icon', 'color', 'group', 'is_active', 'sort_order', 'price', 'avg_hours',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function artisanServices(): HasMany
    {
        return $this->hasMany(ArtisanService::class, 'service_category_id');
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class, 'service_category_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /** Slug key for grouping (matches mobile/public catalog `groups[].key`). */
    public static function catalogGroupKey(?string $group): string
    {
        $raw = $group ?? 'other';

        return Str::slug($raw);
    }

    /** Human-readable section title for seeded `group` values. */
    public static function catalogGroupLabel(?string $group): string
    {
        $raw = $group ?? 'other';

        return match ($raw) {
            'care_wellness' => 'Home chores & care',
            'blue_collar' => 'Artisans',
            'home_property' => 'Home & property',
            'automotive' => 'Automotive',
            'personal_artisan' => 'Personal & Event',
            'support' => 'Tech & Support',
            default => Str::of($raw)->replace('_', ' ')->title()->toString(),
        };
    }
}
