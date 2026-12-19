<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentRequest extends Model
{
    protected $fillable = [
        'user_id', 'order_code', 'plan', 'billing_cycle', 'duration_days',
        'original_amount', 'discount_amount', 'amount', 'coupon_code',
        'utr', 'screenshot_path', 'status', 'admin_note', 'reviewed_by', 'reviewed_at',
    ];

    protected $casts = [
        'original_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'amount' => 'decimal:2',
        'reviewed_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isDuplicateUtr(): bool
    {
        if (!$this->utr) return false;
        return static::where('utr', $this->utr)
            ->where('id', '!=', $this->id)
            ->exists();
    }
}
