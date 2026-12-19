@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto px-2 pb-16 space-y-6">
    <div class="bg-gradient-to-br from-indigo-900 via-slate-900 to-emerald-950 text-white p-7 rounded-3xl shadow-xl space-y-4">
        <span class="inline-flex px-3 py-1 rounded-full bg-amber-400 text-slate-950 text-[10px] font-black uppercase tracking-wider">🎁 Earn Free Pro Days</span>
        <h1 class="text-2xl sm:text-3xl font-black">Invite Friends, Get +{{ $rewardDays }} Days of Pro Free!</h1>
        <p class="text-xs sm:text-sm text-indigo-100 max-w-xl">Share your personal invite link. When a friend joins and logs their first expense, you automatically earn <strong>+{{ $rewardDays }} free days of Full Pro</strong> + <strong>75 XP</strong>!</p>

        <div class="flex flex-col sm:flex-row gap-2.5 pt-2">
            <input type="text" readonly value="{{ $inviteUrl }}" id="refLink" class="flex-1 px-4 py-3 rounded-2xl bg-white/10 border border-white/20 text-white font-mono text-xs select-all">
            <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('refLink').value); this.textContent='Copied ✓';" class="px-5 py-3 rounded-2xl bg-white text-slate-900 font-black text-xs cursor-pointer shrink-0">Copy Link</button>
            <a href="{{ $waShare }}" target="_blank" class="px-5 py-3 rounded-2xl bg-[#25D366] text-white font-black text-xs text-center shrink-0">WhatsApp Share</a>
        </div>
    </div>

    <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="font-black text-slate-900 text-base">Your Invited Friends ({{ $referrals->count() }})</h2>
            <span class="px-3 py-1 rounded-full bg-indigo-50 text-indigo-700 text-xs font-black font-mono">Code: {{ $code }}</span>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($referrals as $ref)
            <div class="py-3 flex items-center justify-between text-xs">
                <div>
                    <p class="font-black text-slate-900">{{ $ref->name }}</p>
                    <p class="text-slate-400">Joined {{ $ref->created_at->diffForHumans() }}</p>
                </div>
                <span class="px-2.5 py-1 rounded-full font-black text-[10px] {{ $ref->referral_rewarded ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                    {{ $ref->referral_rewarded ? '✓ Reward Earned' : 'Pending 1st Log' }}
                </span>
            </div>
            @empty
            <p class="py-6 text-center text-xs text-slate-400">No friends joined yet — share your link in your college or hostel group!</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
