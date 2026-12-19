<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class RecurringBill extends Model
{
    protected $fillable = [
        'user_id', 'category_id', 'title', 'amount', 'frequency',
        'next_due_date', 'payment_method', 'note', 'is_active', 'last_paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'next_due_date' => 'date',
        'is_active' => 'boolean',
        'last_paid_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function daysUntilDue(): int
    {
        return (int) Carbon::today()->diffInDays($this->next_due_date, false);
    }

    public function advanceDueDate(): void
    {
        $next = match ($this->frequency) {
            'weekly' => $this->next_due_date->copy()->addWeek(),
            'yearly' => $this->next_due_date->copy()->addYear(),
            default => $this->next_due_date->copy()->addMonth(),
        };
        $this->next_due_date = $next;
        $this->last_paid_at = now();
        $this->save();
    }
}
