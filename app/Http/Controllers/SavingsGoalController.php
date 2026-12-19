<?php

namespace App\Http\Controllers;

use App\Models\SavingsGoal;
use App\Services\GamificationService;
use Illuminate\Http\Request;

class SavingsGoalController extends Controller
{
    public function index()
    {
        $goals = SavingsGoal::where('user_id', auth()->id())->latest()->get();
        $totalSaved = $goals->sum('saved_amount');
        $totalTarget = $goals->sum('target_amount');

        return view('goals.index', compact('goals', 'totalSaved', 'totalTarget'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:120',
            'target_amount' => 'required|numeric|min:10',
            'saved_amount' => 'nullable|numeric|min:0',
            'target_date' => 'nullable|date',
            'icon' => 'nullable|string|max:10',
            'color' => 'nullable|in:emerald,indigo,amber,rose,cyan',
        ]);

        SavingsGoal::create([
            'user_id' => auth()->id(),
            'title' => $request->title,
            'icon' => $request->icon ?: '🎯',
            'target_amount' => $request->target_amount,
            'saved_amount' => $request->saved_amount ?: 0,
            'target_date' => $request->target_date,
            'color' => $request->color ?: 'emerald',
        ]);

        GamificationService::recordActivity(auth()->user(), 20, 'goal_created');

        return back()->with('success', "🎯 Savings goal '{$request->title}' created! (+20 XP)");
    }

    public function updateAmount(Request $request, $id)
    {
        $goal = SavingsGoal::where('user_id', auth()->id())->findOrFail($id);
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'action' => 'required|in:add,withdraw',
        ]);

        if ($request->action === 'add') {
            $goal->saved_amount = (float) $goal->saved_amount + (float) $request->amount;
            $goal->save();
            GamificationService::recordActivity(auth()->user(), 15, 'goal_deposit');
            $msg = $goal->isCompleted()
                ? "🏆 Goal '{$goal->title}' 100% completed! Amazing saving!"
                : "Added ₹" . number_format($request->amount) . " to '{$goal->title}'! (+15 XP)";
            return back()->with('success', $msg);
        }

        $goal->saved_amount = max((float) $goal->saved_amount - (float) $request->amount, 0);
        $goal->save();
        return back()->with('success', "Withdrew ₹" . number_format($request->amount) . " from '{$goal->title}'.");
    }

    public function destroy($id)
    {
        SavingsGoal::where('user_id', auth()->id())->findOrFail($id)->delete();
        return back()->with('success', 'Savings goal deleted.');
    }
}
