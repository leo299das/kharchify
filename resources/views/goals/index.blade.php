@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto px-2 pb-16 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-6 rounded-3xl border border-slate-200 shadow-sm">
        <div>
            <h1 class="text-2xl font-black text-slate-900">🎯 Savings Goals & Pocket Jars</h1>
            <p class="text-xs text-slate-500 mt-1">Save for a new phone, trip, laptop, or emergency fund with live progress tracking.</p>
        </div>
        <div class="px-5 py-3 rounded-2xl bg-emerald-50 border border-emerald-200 text-right shrink-0">
            <p class="text-[10px] font-black uppercase text-emerald-700">Total Saved</p>
            <p class="text-xl font-black text-emerald-900">₹{{ number_format($totalSaved) }} <span class="text-xs text-emerald-600">/ ₹{{ number_format($totalTarget) }}</span></p>
        </div>
    </div>

    <!-- Create Goal Form -->
    <form action="{{ route('goals.store') }}" method="POST" class="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
        @csrf
        <div class="lg:col-span-2">
            <label class="block text-[11px] font-black text-slate-600 mb-1">Goal Name *</label>
            <input type="text" name="title" required placeholder="e.g. Goa Trip, New iPhone" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold bg-slate-50">
        </div>
        <div>
            <label class="block text-[11px] font-black text-slate-600 mb-1">Target (₹) *</label>
            <input type="number" name="target_amount" min="10" required placeholder="15000" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold bg-slate-50">
        </div>
        <div>
            <label class="block text-[11px] font-black text-slate-600 mb-1">Target Date</label>
            <input type="date" name="target_date" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs font-bold bg-slate-50">
        </div>
        <div>
            <label class="block text-[11px] font-black text-slate-600 mb-1">Icon</label>
            <select name="icon" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs font-bold bg-slate-50">
                <option value="🎯">🎯 Goal</option>
                <option value="📱">📱 Phone</option>
                <option value="✈️">✈️ Trip</option>
                <option value="💻">💻 Laptop</option>
                <option value="🏍️">🏍️ Bike</option>
                <option value="🛡️">🛡️ Emergency</option>
                <option value="🎓">🎓 Education</option>
            </select>
        </div>
        <div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black transition cursor-pointer">+ Create Jar</button>
        </div>
    </form>

    <!-- Goals Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        @forelse($goals as $goal)
        @php
            $pct = $goal->progressPercent();
            $daily = $goal->dailySaveNeeded();
        @endphp
        <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm space-y-4">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-2xl bg-emerald-50 border border-emerald-200 flex items-center justify-center text-2xl">{{ $goal->icon }}</div>
                    <div>
                        <h3 class="font-black text-slate-900 text-base">{{ $goal->title }}</h3>
                        <p class="text-xs text-slate-500">
                            @if($goal->isCompleted())
                                <span class="text-emerald-600 font-black">🏆 Goal Completed!</span>
                            @elseif($daily)
                                Save <strong>₹{{ number_format($daily) }}/day</strong> to reach by {{ $goal->target_date->format('d M Y') }}
                            @else
                                Keep adding whenever you save!
                            @endif
                        </p>
                    </div>
                </div>
                <form action="{{ route('goals.destroy', $goal->id) }}" method="POST" onsubmit="return confirm('Delete this goal?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="text-slate-400 hover:text-rose-600 text-sm cursor-pointer">🗑</button>
                </form>
            </div>

            <div>
                <div class="flex justify-between text-xs font-black mb-1.5">
                    <span class="text-emerald-700">₹{{ number_format($goal->saved_amount) }}</span>
                    <span class="text-slate-500">{{ $pct }}% of ₹{{ number_format($goal->target_amount) }}</span>
                </div>
                <div class="w-full h-3.5 rounded-full bg-slate-100 overflow-hidden">
                    <div class="h-full rounded-full bg-gradient-to-r from-emerald-400 to-teal-500 transition-all duration-700" style="width: {{ $pct }}%"></div>
                </div>
            </div>

            <form action="{{ route('goals.amount', $goal->id) }}" method="POST" class="flex items-center gap-2 pt-2">
                @csrf
                <input type="number" name="amount" min="1" step="1" required placeholder="Amount ₹" class="flex-1 px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold">
                <button type="submit" name="action" value="add" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black cursor-pointer">+ Add</button>
                <button type="submit" name="action" value="withdraw" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">− Take</button>
            </form>
        </div>
        @empty
        <div class="md:col-span-2 bg-white p-12 rounded-3xl border border-dashed border-slate-300 text-center text-slate-400">
            <p class="text-3xl mb-2">🎯</p>
            <p class="font-bold text-slate-600 text-sm">No savings goals yet.</p>
            <p class="text-xs mt-1">Create a Pocket Jar above and watch your savings grow!</p>
        </div>
        @endforelse
    </div>
</div>
@endsection
