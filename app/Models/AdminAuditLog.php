<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminAuditLog extends Model
{
    protected $fillable = ['admin_id', 'action', 'target_type', 'target_id', 'details'];

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public static function record(string $action, ?string $targetType = null, ?int $targetId = null, ?string $details = null): void
    {
        try {
            static::create([
                'admin_id' => auth()->id(),
                'action' => $action,
                'target_type' => $targetType,
                'target_id' => $targetId,
                'details' => $details,
            ]);
        } catch (\Throwable $e) {
            // Do not break user flow if audit logging fails
        }
    }
}
