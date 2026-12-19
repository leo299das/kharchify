<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\User;

class PlanGate
{
    public static function monthlyExpenseLimit(User $user): ?int
    {
        return match ($user->effectivePlan()) {
            User::PLAN_FREE => 30,
            User::PLAN_BASIC => 150,
            default => null, // Unlimited
        };
    }

    public static function monthlyExpensesUsed(User $user): int
    {
        return Expense::where('user_id', $user->id)
            ->whereMonth('expense_date', now()->month)
            ->whereYear('expense_date', now()->year)
            ->count();
    }

    public static function remainingExpenses(User $user): ?int
    {
        $limit = static::monthlyExpenseLimit($user);
        if ($limit === null) return null;
        return max($limit - static::monthlyExpensesUsed($user), 0);
    }

    public static function canAddExpense(User $user): bool
    {
        $remaining = static::remainingExpenses($user);
        return $remaining === null || $remaining > 0;
    }

    public static function priceFor(string $plan, string $cycle = 'monthly'): float
    {
        $monthly = match ($plan) {
            User::PLAN_BASIC => 49.0,
            User::PLAN_MEDIUM => 94.0,
            User::PLAN_PRO => 150.0,
            default => 0.0,
        };
        if ($cycle === 'yearly') {
            return round($monthly * 10, 2); // 2 months free on yearly!
        }
        return $monthly;
    }

    public static function durationFor(string $cycle = 'monthly'): int
    {
        return $cycle === 'yearly' ? 365 : 30;
    }
}
