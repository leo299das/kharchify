@extends('layouts.app')

@section('content')
<div class="max-w-xl mx-auto px-2 pb-16 space-y-6">
    <div class="flex items-center justify-between gap-3">
        <h1 class="text-xl font-black text-slate-900">✨ Kharchify Wrapped</h1>
        <form method="GET" action="{{ route('wrapped.index') }}" class="flex items-center gap-2">
            <input type="month" name="month" value="{{ $monthDate->format('Y-m') }}" onchange="this.form.submit()" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-xs font-bold">
        </form>
    </div>

    <!-- Shareable Story Card -->
    <div class="rounded-[2.2rem] bg-gradient-to-br from-slate-900 via-indigo-950 to-emerald-950 text-white p-7 sm:p-8 shadow-2xl border border-white/10 space-y-6 relative overflow-hidden">
        <div class="flex items-center justify-between">
            <span class="px-3 py-1 rounded-full bg-white/10 text-emerald-300 text-[10px] font-black uppercase tracking-wider">{{ $monthDate->format('F Y') }} Recap</span>
            <span class="text-xs font-black tracking-widest text-white/80">KHARCHIFY</span>
        </div>

        <div>
            <p class="text-indigo-200 text-xs font-bold uppercase tracking-wider">Your Money Persona</p>
            <h2 class="text-3xl font-black mt-1">{{ $persona['title'] }}</h2>
            <p class="text-xs text-slate-300 mt-1">{{ $persona['desc'] }}</p>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div class="p-4 rounded-2xl bg-white/10 backdrop-blur-sm">
                <p class="text-[10px] uppercase font-bold text-rose-300">Total Spent</p>
                <p class="text-2xl font-black mt-1">₹{{ number_format($totalSpent) }}</p>
            </div>
            <div class="p-4 rounded-2xl bg-white/10 backdrop-blur-sm">
                <p class="text-[10px] uppercase font-bold text-emerald-300">Total Earned</p>
                <p class="text-2xl font-black mt-1">₹{{ number_format($totalIncome) }}</p>
            </div>
            <div class="p-4 rounded-2xl bg-white/10 backdrop-blur-sm">
                <p class="text-[10px] uppercase font-bold text-amber-300">Top Category</p>
                <p class="text-base font-black mt-1 truncate">{{ $topCat['name'] ?? 'None' }}</p>
                @if($topCat)<p class="text-[11px] text-slate-300">₹{{ number_format($topCat['total']) }}</p>@endif
            </div>
            <div class="p-4 rounded-2xl bg-white/10 backdrop-blur-sm">
                <p class="text-[10px] uppercase font-bold text-cyan-300">Savings Rate</p>
                <p class="text-2xl font-black mt-1">{{ $savingsRate }}%</p>
            </div>
        </div>

        <div class="flex items-center justify-between pt-3 border-t border-white/10 text-xs">
            <div>
                <span class="text-slate-400">Biggest Spend:</span>
                <strong class="text-white ml-1">{{ $biggest ? $biggest->paid_to . ' (₹' . number_format($biggest->amount) . ')' : 'None' }}</strong>
            </div>
            <div class="px-2.5 py-1 rounded-full bg-amber-400/20 text-amber-300 font-black">
                🔥 {{ $user->streak_count ?? 0 }}d Streak
            </div>
        </div>

        <div class="text-center pt-2">
            <p class="text-[10px] text-slate-400">Track yours free at <strong class="text-emerald-300">kharchify.dpdns.org</strong></p>
        </div>
    </div>

    <!-- Share Buttons -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <a href="https://wa.me/?text={{ urlencode($shareText) }}" target="_blank" class="py-3.5 px-4 rounded-2xl bg-[#25D366] hover:bg-[#20bd5a] text-white font-black text-xs text-center shadow-lg transition">
            💬 Share on WhatsApp Status
        </a>
        <button type="button" onclick="navigator.clipboard.writeText(@js($shareText)); this.textContent='Copied ✓';" class="py-3.5 px-4 rounded-2xl bg-slate-900 hover:bg-indigo-600 text-white font-black text-xs shadow-lg transition cursor-pointer">
            📋 Copy Caption for Instagram
        </button>
    </div>
</div>
@endsection
