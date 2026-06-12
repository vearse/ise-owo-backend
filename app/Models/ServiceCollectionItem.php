<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceCollectionItem extends Model
{
    protected $fillable = ['service_collection_id', 'service_id', 'step_order', 'notes', 'is_optional'];

    public function collection()
    {
        return $this->belongsTo(ServiceCollection::class, 'service_collection_id');
    }

    public function serviceCollection()
    {
        return $this->belongsTo(ServiceCollection::class, 'service_collection_id');
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }
}
