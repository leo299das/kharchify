<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    protected $fillable = [
        'title', 'message', 'style', 'audience',
        'cta_text', 'cta_url', 'is_active', 'expires_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'expires_at' => 'datetime',
    ];

    public static function activeFor(User $user)
    {
        $isFree = ($user->effectivePlan() === User::PLAN_FREE);
        return static::where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->where(function ($q) use ($isFree) {
                $q->where('audience', 'all')
                  ->orWhere('audience', $isFree ? 'free' : 'paid');
            })
            ->latest()
            ->first();
    }
}
