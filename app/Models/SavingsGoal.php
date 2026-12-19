<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class SavingsGoal extends Model
{
    protected $fillable = [
        'user_id', 'title', 'icon', 'target_amount',
        'saved_amount', 'target_date', 'color',
    ];

    protected $casts = [
        'target_amount' => 'decimal:2',
        'saved_amount' => 'decimal:2',
        'target_date' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function progressPercent(): float
    {
        if ((float) $this->target_amount <= 0) return 0;
        return min(round(((float) $this->saved_amount / (float) $this->target_amount) * 100, 1), 100);
    }

    public function isCompleted(): bool
    {
        return (float) $this->saved_amount >= (float) $this->target_amount;
    }

    public function dailySaveNeeded(): ?float
    {
        if (!$this->target_date || $this->isCompleted()) return null;
        $days = max(Carbon::today()->diffInDays($this->target_date, false), 1);
        $remaining = max((float) $this->target_amount - (float) $this->saved_amount, 0);
        return round($remaining / $days, 2);
    }
}
