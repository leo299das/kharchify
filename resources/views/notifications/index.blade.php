@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto px-2 pb-16 space-y-5">
    <div class="flex items-center justify-between bg-white p-6 rounded-3xl border border-slate-200 shadow-sm">
        <div>
            <h1 class="text-2xl font-black text-slate-900">🔔 Notifications</h1>
            <p class="text-xs text-slate-500 mt-1">Updates on your payments, streaks, trials, and referral rewards.</p>
        </div>
        <a href="{{ route('dashboard') }}" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold hover:bg-slate-200">← Dashboard</a>
    </div>

    <div class="space-y-3">
        @forelse($notifications as $n)
        @php
            $dot = match($n->type) {
                'success' => 'bg-emerald-500',
                'warning' => 'bg-amber-500',
                'reward' => 'bg-indigo-500',
                default => 'bg-slate-400',
            };
        @endphp
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-start gap-3.5">
            <span class="w-2.5 h-2.5 rounded-full {{ $dot }} mt-1.5 shrink-0"></span>
            <div class="flex-1 min-w-0">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-black text-slate-900 text-sm">{{ $n->title }}</h3>
                    <span class="text-[11px] text-slate-400 shrink-0">{{ $n->created_at->diffForHumans() }}</span>
                </div>
                <p class="text-xs text-slate-600 mt-1">{{ $n->message }}</p>
                @if($n->action_url)
                <a href="{{ $n->action_url }}" class="inline-block mt-2 text-xs font-bold text-indigo-600 hover:underline">View →</a>
                @endif
            </div>
        </div>
        @empty
        <div class="bg-white p-12 rounded-3xl border border-dashed border-slate-300 text-center text-slate-400">
            <p class="text-3xl mb-2">🔔</p>
            <p class="font-bold text-slate-600 text-sm">You're all caught up!</p>
        </div>
        @endforelse
    </div>

    {{ $notifications->links() }}
</div>
@endsection
