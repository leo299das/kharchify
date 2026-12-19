<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Console\Command;

class CheckSubscriptionsCommand extends Command
{
    protected $signature = 'kharchify:check-subscriptions';
    protected $description = 'Downgrade expired paid plans and send upcoming expiry notifications';

    public function handle(): int
    {
        $downgraded = 0;
        $warned = 0;

        // Downgrade expired paid plans (skip admins)
        $expired = User::where('is_admin', false)
            ->whereIn('plan', [User::PLAN_BASIC, User::PLAN_MEDIUM, User::PLAN_PRO])
            ->whereNotNull('plan_expires_at')
            ->where('plan_expires_at', '<', now())
            ->get();

        foreach ($expired as $user) {
            $oldPlan = strtoupper($user->plan);
            $user->plan = User::PLAN_FREE;
            $user->save();
            UserNotification::send(
                $user->id,
                'Plan Expired',
                "Your {$oldPlan} plan has ended and your account switched to Free. All your data is safe — renew anytime!",
                'warning',
                route('plans.show')
            );
            $downgraded++;
        }

        // Warn users expiring within 3 days
        $expiringSoon = User::where('is_admin', false)
            ->whereIn('plan', [User::PLAN_BASIC, User::PLAN_MEDIUM, User::PLAN_PRO])
            ->whereNotNull('plan_expires_at')
            ->whereBetween('plan_expires_at', [now(), now()->addDays(3)])
            ->get();

        foreach ($expiringSoon as $user) {
            $alreadyWarned = UserNotification::where('user_id', $user->id)
                ->where('title', 'Plan Expiring Soon')
                ->where('created_at', '>=', now()->subDay())
                ->exists();
            if (!$alreadyWarned) {
                $days = max((int) ceil(now()->diffInHours($user->plan_expires_at) / 24), 1);
                UserNotification::send(
                    $user->id,
                    'Plan Expiring Soon',
                    "Your " . strtoupper($user->plan) . " plan expires in {$days} day(s). Renew now to keep Pro features active!",
                    'warning',
                    route('plans.show')
                );
                $warned++;
            }
        }

        $this->info("Checked subscriptions: {$downgraded} downgraded, {$warned} warned.");
        return self::SUCCESS;
    }
}
