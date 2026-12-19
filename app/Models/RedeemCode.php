<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RedeemCode extends Model
{
    protected $fillable = [
        'code', 'plan', 'duration_days', 'note',
        'created_by', 'redeemed_by', 'redeemed_at', 'expires_at',
    ];

    protected $casts = [
        'redeemed_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function redeemer()
    {
        return $this->belongsTo(User::class, 'redeemed_by');
    }

    public function isAvailable(): bool
    {
        if ($this->redeemed_at !== null) return false;
        if ($this->expires_at && $this->expires_at->isPast()) return false;
        return true;
    }
}
