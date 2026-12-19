<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $fillable = [
        'code', 'type', 'value', 'plan_scope',
        'max_uses', 'used_count', 'expires_at', 'is_active',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function isValidFor(string $plan): bool
    {
        if (!$this->is_active) return false;
        if ($this->expires_at && $this->expires_at->isPast()) return false;
        if ($this->max_uses !== null && $this->used_count >= $this->max_uses) return false;
        if ($this->plan_scope && $this->plan_scope !== $plan) return false;
        return true;
    }

    public function calculateDiscount(float $amount): float
    {
        if ($this->type === 'flat') {
            return round(min((float) $this->value, $amount), 2);
        }
        return round(min($amount * ((float) $this->value / 100), $amount), 2);
    }
}
