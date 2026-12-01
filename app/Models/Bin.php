<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Bin extends Model
{
    use HasFactory;

    protected $fillable = [
        'bin_code', 'location_name', 'latitude', 'longitude',
        'fill_level', 'status', 'is_active', 'flood_risk_score',
        'flood_risk_expires_at', 'fill_rate_per_day', 'fill_rate_updated_at',
        'simulation_remainder',
    ];

    protected $casts = [
        'fill_rate_updated_at' => 'datetime',
        'flood_risk_expires_at' => 'datetime',
        'simulation_remainder' => 'float',
        'is_active' => 'boolean',
    ];

    public function getCurrentFloodRiskScoreAttribute(): int
    {
        if ($this->flood_risk_expires_at && $this->flood_risk_expires_at->isPast()) {
            return 0;
        }

        return (int) $this->flood_risk_score;
    }

    public function getPredictedFillLevelAttribute(): int
    {
        return min(100, (int) round($this->fill_level + $this->fill_rate_per_day));
    }

    public function getIsPredictedFullAttribute(): bool
    {
        return $this->predicted_fill_level >= 80 && $this->fill_level < 80;
    }

    public function reports()
    {
        return $this->hasMany(Report::class);
    }

    public function collections()
    {
        return $this->hasMany(Collection::class);
    }

    public function scopeFull($query)
    {
        return $query->where('fill_level', '>=', 80);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
