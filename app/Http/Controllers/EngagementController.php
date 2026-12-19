<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\CategoryBudget;
use App\Models\Expense;
use App\Models\Income;
use App\Models\UserNotification;
use App\Services\GamificationService;
use App\Services\PlanGate;
use App\Services\QuickAddParser;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EngagementController extends Controller
{
    public function quickAdd(Request $request)
    {
        $request->validate([
            'text' => 'required|string|max:200',
        ]);

        $user = auth()->user();
        if (!PlanGate::canAddExpense($user)) {
            $limit = PlanGate::monthlyExpenseLimit($user);
            return redirect()->route('plans.show')->with('warning', "You've reached your {$limit} expenses/month limit. Upgrade for unlimited logging!");
        }

        $parsed = QuickAddParser::parse($request->text, $user->id);
        if (!$parsed) {
            return back()->with('warning', 'Could not detect an amount. Try format like: "chai 20 upi" or "zomato 340 cash".');
        }

        Expense::create([
            'user_id' => $user->id,
            'category_id' => $parsed['category_id'],
            'amount' => $parsed['amount'],
            'paid_to' => $parsed['paid_to'],
            'payment_method' => $parsed['payment_method'],
            'note' => 'Quick-Add: ' . $request->text,
            'expense_date' => $parsed['expense_date'],
        ]);

        $gamify = GamificationService::recordActivity($user, 10, 'quick_add');

        return back()->with('success', "⚡ Logged ₹" . number_format($parsed['amount'], 2) . " for {$parsed['paid_to']} ({$parsed['payment_method']})! (+10 XP • 🔥 {$gamify['streak']}-day streak)");
    }

    public function noSpendDay()
    {
        $user = auth()->user();
        $todaySpent = Expense::where('user_id', $user->id)->whereDate('expense_date', Carbon::today())->sum('amount');

        if ($todaySpent > 0) {
            return back()->with('warning', "You already logged ₹" . number_format($todaySpent) . " today — no-spend badge is for ₹0 days!");
        }

        $already = $user->last_activity_date && Carbon::parse($user->last_activity_date)->isToday();
        $gamify = GamificationService::recordActivity($user, $already ? 0 : 25, 'no_spend_day');

        return back()->with('success', $already
            ? "🔥 Streak already active today ({$gamify['streak']} days)!"
            : "🏆 No-Spend Day claimed! +25 XP • 🔥 {$gamify['streak']}-day streak!");
    }

    public function notifications()
    {
        $notifications = UserNotification::where('user_id', auth()->id())
            ->latest()
            ->paginate(25);

        UserNotification::where('user_id', auth()->id())
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return view('notifications.index', compact('notifications'));
    }

    public function wrapped(Request $request)
    {
        $user = auth()->user();
        $monthParam = $request->get('month', now()->format('Y-m'));
        $monthDate = Carbon::createFromFormat('Y-m', $monthParam) ?: now();

        $expenses = Expense::with('category')
            ->where('user_id', $user->id)
            ->whereYear('expense_date', $monthDate->year)
            ->whereMonth('expense_date', $monthDate->month)
            ->get();

        $totalSpent = (float) $expenses->sum('amount');
        $totalIncome = (float) Income::where('user_id', $user->id)
            ->whereYear('income_date', $monthDate->year)
            ->whereMonth('income_date', $monthDate->month)
            ->sum('amount');

        $netSaved = $totalIncome - $totalSpent;
        $savingsRate = $totalIncome > 0 ? round(($netSaved / $totalIncome) * 100) : 0;

        $topCat = $expenses->groupBy('category_id')->map(function ($group) {
            return [
                'name' => $group->first()->category->name ?? 'General',
                'total' => (float) $group->sum('amount'),
                'count' => $group->count(),
            ];
        })->sortByDesc('total')->first();

        $biggest = $expenses->sortByDesc('amount')->first();
        $topMerchant = $expenses->groupBy('paid_to')->map(fn ($g) => (float) $g->sum('amount'))->sortDesc()->keys()->first();

        $persona = match (true) {
            $savingsRate >= 40 => ['title' => 'Super Saver 🦸', 'desc' => 'Saving like a pro — wealth builder energy!'],
            $savingsRate >= 15 => ['title' => 'Balanced Planner ⚖️', 'desc' => 'Smart spending with healthy cash flow.'],
            $totalSpent == 0 => ['title' => 'Ghost Spender 👻', 'desc' => 'Zero tracked expenses this month!'],
            ($topCat && str_contains(strtolower($topCat['name']), 'food')) => ['title' => 'Foodie Explorer 🍕', 'desc' => 'Good food fuels great days!'],
            default => ['title' => 'Weekend Spender ⚡', 'desc' => 'Living life — watch those top leaks!'],
        };

        $refCode = $user->ensureReferralCode();
        $shareText = "My {$monthDate->format('F Y')} Kharchify Wrapped: Spent ₹" . number_format($totalSpent)
            . ($topCat ? " | Top: {$topCat['name']}" : "")
            . " | Persona: {$persona['title']}. Track yours free: " . url('/register?ref=' . $refCode);

        return view('wrapped.index', compact(
            'monthDate', 'totalSpent', 'totalIncome', 'netSaved',
            'savingsRate', 'expenses', 'topCat', 'biggest', 'topMerchant',
            'persona', 'shareText', 'user'
        ));
    }

    public function referrals()
    {
        $user = auth()->user();
        $code = $user->ensureReferralCode();
        $inviteUrl = url('/register?ref=' . $code);
        $referrals = $user->referrals()->latest()->get();
        $rewardDays = (int) \App\Models\AppSetting::get('referral_reward_days', 7);
        $waShare = 'https://wa.me/?text=' . urlencode("Track every rupee, split bills & get a 7-day Pro trial on Kharchify! Join free with my invite link: {$inviteUrl}");

        return view('referrals.index', compact('code', 'inviteUrl', 'referrals', 'rewardDays', 'waShare'));
    }

    public function categoryBudgets()
    {
        $userId = auth()->id();
        $categories = Category::where('user_id', $userId)->orderBy('name')->get();
        $budgets = CategoryBudget::where('user_id', $userId)->get()->keyBy('category_id');
        $spentByCat = Expense::select('category_id', DB::raw('SUM(amount) as total'))
            ->where('user_id', $userId)
            ->whereMonth('expense_date', now()->month)
            ->whereYear('expense_date', now()->year)
            ->groupBy('category_id')
            ->pluck('total', 'category_id');

        return view('categories.budgets', compact('categories', 'budgets', 'spentByCat'));
    }

    public function saveCategoryBudget(Request $request)
    {
        $request->validate([
            'category_id' => 'required|exists:categories,id',
            'monthly_limit' => 'required|numeric|min:0',
        ]);

        $cat = Category::where('user_id', auth()->id())->findOrFail($request->category_id);

        if ((float) $request->monthly_limit <= 0) {
            CategoryBudget::where('user_id', auth()->id())->where('category_id', $cat->id)->delete();
            return back()->with('success', "Budget removed for '{$cat->name}'.");
        }

        CategoryBudget::updateOrCreate(
            ['user_id' => auth()->id(), 'category_id' => $cat->id],
            ['monthly_limit' => $request->monthly_limit]
        );

        return back()->with('success', "Monthly limit ₹" . number_format($request->monthly_limit) . " saved for '{$cat->name}'!");
    }
}
