<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

/**
 * Offer model for promotions and deals
 */
class Offer extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'starts_at',
        'ends_at',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'active' => 'boolean',
        ];
    }

    /**
     * Check if offer is currently active
     */
    public function isActive(): bool
    {
        $now = now();
        return $this->active 
            && $this->starts_at <= $now 
            && $this->ends_at >= $now;
    }

    /**
     * Check if offer has expired
     */
    public function hasExpired(): bool
    {
        return $this->ends_at < now();
    }

    /**
     * Scope for active offers
     */
    public function scopeActive(Builder $query): Builder
    {
        $now = now();
        return $query->where('active', true)
                    ->where('starts_at', '<=', $now)
                    ->where('ends_at', '>=', $now);
    }

    /**
     * Scope for upcoming offers
     */
    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('active', true)
                    ->where('starts_at', '>', now());
    }
}