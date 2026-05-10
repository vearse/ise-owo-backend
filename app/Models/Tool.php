<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tool extends Model
{
    /** @use HasFactory<\Database\Factories\ToolFactory> */
    use HasFactory;

    protected $fillable = ['name', 'slug', 'icon', 'category', 'description', 'is_active'];

    public function services()
    {
        return $this->belongsToMany(Service::class, 'service_tools')
                    ->withPivot('is_required', 'is_recommended', 'priority')
                    ->withTimestamps();
    }

    public function artisanTools()
    {
        return $this->hasMany(ArtisanTool::class, 'tool_id');
    }
}
