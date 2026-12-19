@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto px-2 pb-16 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white p-6 rounded-3xl border border-slate-200 shadow-sm">
        <div>
            <h1 class="text-2xl font-black text-slate-900">📊 Category-Wise Budgets</h1>
            <p class="text-xs text-slate-500 mt-1">Set monthly limits for each category ({{ now()->format('F Y') }}). Enter `0` to remove a limit.</p>
        </div>
        <a href="{{ route('categories.index') }}" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold hover:bg-slate-200">← Back to Categories</a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @forelse($categories as $cat)
        @php
            $spent = (float) ($spentByCat[$cat->id] ?? 0);
            $budget = $budgets[$cat->id] ?? null;
            $limit = $budget ? (float) $budget->monthly_limit : 0;
            $pct = $limit > 0 ? min(round(($spent / $limit) * 100, 1), 100) : 0;
            $barColor = ($limit > 0 && $spent > $limit) ? 'from-rose-500 to-red-600' : ($pct >= 80 ? 'from-amber-400 to-orange-500' : 'from-emerald-400 to-teal-500');
        @endphp
        <div class="bg-white p-5 rounded-3xl border border-slate-200 shadow-sm space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="font-black text-slate-900">{{ $cat->name }}</h3>
                <span class="text-xs font-bold {{ ($limit > 0 && $spent > $limit) ? 'text-rose-600' : 'text-slate-600' }}">
                    ₹{{ number_format($spent) }}{{ $limit > 0 ? ' / ₹' . number_format($limit) : '' }}
                </span>
            </div>

            @if($limit > 0)
            <div class="w-full h-3 rounded-full bg-slate-100 overflow-hidden">
                <div class="h-full rounded-full bg-gradient-to-r {{ $barColor }}" style="width: {{ $pct }}%"></div>
            </div>
            <p class="text-[11px] font-bold {{ $spent > $limit ? 'text-rose-600' : 'text-slate-500' }}">
                {{ $spent > $limit ? 'Over by ₹' . number_format($spent - $limit) : $pct . '% used • ₹' . number_format($limit - $spent) . ' left' }}
            </p>
            @endif

            <form action="{{ route('categories.budgets.save') }}" method="POST" class="flex items-center gap-2">
                @csrf
                <input type="hidden" name="category_id" value="{{ $cat->id }}">
                <input type="number" name="monthly_limit" value="{{ $limit > 0 ? round($limit) : '' }}" min="0" step="100" placeholder="Monthly limit ₹" class="flex-1 px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold">
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-indigo-600 text-white text-xs font-black cursor-pointer">Save</button>
            </form>
        </div>
        @empty
        <div class="md:col-span-2 bg-white p-10 rounded-3xl border border-dashed border-slate-300 text-center text-slate-500 text-sm">
            Create categories first to assign monthly budgets.
        </div>
        @endforelse
    </div>
</div>
@endsection
