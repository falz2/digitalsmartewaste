<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WeatherAlert extends Model
{
    protected $fillable = [
        'area_name', 'severity', 'rainfall_mm', 'latitude', 'longitude',
        'radius_km', 'source', 'valid_until',
    ];

    protected $casts = [
        'valid_until' => 'datetime',
    ];

    public function scopeActive($query)
    {
        return $query->where('valid_until', '>', now());
    }
}
