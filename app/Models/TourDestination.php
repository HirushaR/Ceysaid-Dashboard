<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TourDestination extends Model
{
    protected $fillable = ['name', 'normalized_name', 'active'];

    protected $casts = ['active' => 'boolean'];

    public static function activeNames(): array
    {
        return static::query()->where('active', true)->orderBy('name')->pluck('name')->all();
    }
}
