<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Expense;
use App\Models\RecurringBill;
use App\Services\GamificationService;
use Illuminate\Http\Request;

class RecurringBillController extends Controller
{
    public function index()
    {
        $userId = auth()->id();
        $bills = RecurringBill::with('category')
            ->where('user_id', $userId)
            ->orderBy('next_due_date', 'asc')
            ->get();

        $categories = Category::where('user_id', $userId)->orderBy('name')->get();
        $monthlyTotal = $bills->where('is_active', true)->sum(function ($b) {
            return match ($b->frequency) {
                'weekly' => (float) $b->amount * 4,
                'yearly' => (float) $b->amount / 12,
                default => (float) $b->amount,
            };
        });

        return view('bills.index', compact('bills', 'categories', 'monthlyTotal'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:120',
            'amount' => 'required|numeric|min:1',
            'frequency' => 'required|in:weekly,monthly,yearly',
            'next_due_date' => 'required|date',
            'category_id' => 'nullable|exists:categories,id',
            'payment_method' => 'nullable|string|max:80',
            'note' => 'nullable|string|max:500',
        ]);

        RecurringBill::create([
            'user_id' => auth()->id(),
            'category_id' => $request->category_id,
            'title' => $request->title,
            'amount' => $request->amount,
            'frequency' => $request->frequency,
            'next_due_date' => $request->next_due_date,
            'payment_method' => $request->payment_method ?: 'UPI / GPay / PhonePe',
            'note' => $request->note,
        ]);

        return back()->with('success', "Recurring bill '{$request->title}' added!");
    }

    public function markPaid($id)
    {
        $user = auth()->user();
        $bill = RecurringBill::where('user_id', $user->id)->findOrFail($id);

        $catId = $bill->category_id;
        if (!$catId) {
            $cat = Category::firstOrCreate(['user_id' => $user->id, 'name' => 'Bills & Subscriptions']);
            $catId = $cat->id;
        }

        Expense::create([
            'user_id' => $user->id,
            'category_id' => $catId,
            'amount' => $bill->amount,
            'paid_to' => $bill->title,
            'payment_method' => $bill->payment_method,
            'note' => 'Auto-logged from Recurring Bill (' . ucfirst($bill->frequency) . ')',
            'expense_date' => now()->toDateString(),
        ]);

        $bill->advanceDueDate();
        GamificationService::recordActivity($user, 15, 'bill_paid');

        return back()->with('success', "✅ '{$bill->title}' marked paid, logged as expense, and next due date moved to " . $bill->next_due_date->format('d M Y') . "! (+15 XP)");
    }

    public function destroy($id)
    {
        RecurringBill::where('user_id', auth()->id())->findOrFail($id)->delete();
        return back()->with('success', 'Recurring bill removed.');
    }
}
