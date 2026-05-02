<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class State extends Model
{
    protected $fillable = ['country_id', 'name', 'code', 'is_active', 'marketplace_serviced'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'marketplace_serviced' => 'boolean',
        ];
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function lgas(): HasMany
    {
        return $this->hasMany(Lga::class);
    }
}
