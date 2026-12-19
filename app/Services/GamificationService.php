<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\User;
use App\Models\UserNotification;
use Carbon\Carbon;

class GamificationService
{
    public static function recordActivity(User $user, int $xp = 10, string $reason = ''): array
    {
        $today = Carbon::today();
        $last = $user->last_activity_date ? Carbon::parse($user->last_activity_date) : null;
        $oldStreak = (int) ($user->streak_count ?? 0);

        if (!$last) {
            $user->streak_count = 1;
        } elseif ($last->isSameDay($today)) {
            // Already logged today, keep streak as-is
        } elseif ($last->isSameDay($today->copy()->subDay())) {
            $user->streak_count = $oldStreak + 1;
        } else {
            $user->streak_count = 1;
        }

        if ($user->streak_count > ($user->streak_best ?? 0)) {
            $user->streak_best = $user->streak_count;
        }

        $user->last_activity_date = $today;
        $user->xp_points = (int) ($user->xp_points ?? 0) + $xp;
        $user->save();

        // Check milestone rewards
        if ($user->streak_count === 7 && $oldStreak < 7) {
            $user->xp_points += 50;
            $user->save();
            UserNotification::send($user->id, '🔥 7-Day Streak Unlocked!', 'Amazing consistency! You earned +50 bonus XP.', 'reward', route('dashboard'));
        }

        // First-activity referral reward
        if ($user->referred_by && !$user->referral_rewarded) {
            $rewardDays = (int) AppSetting::get('referral_reward_days', 7);
            $referrer = User::find($user->referred_by);
            if ($referrer && $rewardDays > 0) {
                $referrer->addPlanDays(User::PLAN_PRO, $rewardDays);
                $referrer->xp_points = (int) ($referrer->xp_points ?? 0) + 75;
                $referrer->save();
                UserNotification::send(
                    $referrer->id,
                    '🎁 Referral Reward Unlocked!',
                    "{$user->name} started tracking on Kharchify! You earned +{$rewardDays} free days of Pro and +75 XP.",
                    'reward',
                    route('plans.show')
                );
                $user->referral_rewarded = true;
                $user->save();
            }
        }

        return [
            'streak' => $user->streak_count,
            'xp' => $user->xp_points,
        ];
    }

    public static function badgesFor(User $user): array
    {
        $expCount = $user->expenses()->count();
        $goalsCount = $user->savingsGoals()->count();
        $refsCount = $user->referrals()->count();
        $best = (int) ($user->streak_best ?? 0);

        return [
            ['icon' => '🌱', 'name' => 'First Log', 'unlocked' => $expCount >= 1, 'desc' => 'Log 1 expense'],
            ['icon' => '⚡', 'name' => '10 Logs', 'unlocked' => $expCount >= 10, 'desc' => 'Track 10 spends'],
            ['icon' => '🔥', 'name' => '7-Day Streak', 'unlocked' => $best >= 7, 'desc' => '7 days in a row'],
            ['icon' => '🎯', 'name' => 'Goal Setter', 'unlocked' => $goalsCount >= 1, 'desc' => 'Create a savings goal'],
            ['icon' => '🤝', 'name' => 'Inviter', 'unlocked' => $refsCount >= 1, 'desc' => 'Refer 1 friend'],
            ['icon' => '👑', 'name' => 'Pro Member', 'unlocked' => $user->isPro(), 'desc' => 'Active Pro / Trial'],
        ];
    }
}
