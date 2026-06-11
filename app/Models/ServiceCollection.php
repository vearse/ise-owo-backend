<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceCollection extends Model
{
    /** @use HasFactory<\Database\Factories\ServiceCollectionFactory> */
    use HasFactory;

     protected $fillable = ['name', 'slug', 'description', 'icon', 'group', 'is_active', 'sort_order'];

    public function items()
    {
        return $this->hasMany(ServiceCollectionItem::class)->orderBy('step_order');
    }

    public function services()
    {
        return $this->belongsToMany(Service::class, 'service_collection_items')
                    ->withPivot('step_order', 'notes', 'is_optional')
                    ->orderBy('step_order');
    }

    public function tiers()
    {
        return $this->hasMany(CollectionTier::class)->orderBy('sort_order');
    }
}
