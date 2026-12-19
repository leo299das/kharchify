@extends('layouts.app')

@section('content')

@php
    $user = Auth::user();
    $plans = App\Models\User::getAvailablePlans();
    $currentPlanKey = $user->effectivePlan();
    $daysLeft = $user->planDaysRemaining();
    $trialEnabled = App\Models\AppSetting::get('trial_enabled', '1') === '1';
    $trialDays = max((int) App\Models\AppSetting::get('trial_days', 7), 1);
    $recentPayments = App\Models\PaymentRequest::where('user_id', $user->id)->latest()->take(5)->get();
@endphp

<div class="px-2 py-4 md:py-8 max-w-7xl mx-auto space-y-8 pb-16" x-data="{ cycle: 'monthly' }">

    <!-- Header -->
    <div class="text-center max-w-3xl mx-auto space-y-3">
        <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-emerald-50 text-emerald-800 text-xs font-black uppercase tracking-wider border border-emerald-200">
            <span>⚡ 0% Fee Direct FamPay UPI • Instant Gift Code Activation</span>
        </div>
        <h1 class="text-3xl sm:text-5xl font-black text-slate-900 tracking-tight">
            Kharchify <span class="text-indigo-600">Plans & Billing</span>
        </h1>
        <p class="text-slate-500 text-sm sm:text-base font-medium">
            Pay directly via FamPay / GPay / PhonePe UPI — zero gateway fees. Save 2 months free on yearly billing!
        </p>

        @if($daysLeft !== null)
        <div class="inline-flex items-center gap-2 px-4 py-2 rounded-2xl {{ $user->isOnTrial() ? 'bg-indigo-50 text-indigo-800 border-indigo-200' : 'bg-amber-50 text-amber-900 border-amber-200' }} border text-xs font-black">
            {{ $user->isOnTrial() ? '🚀 Free Pro Trial Active' : '👑 ' . strtoupper($currentPlanKey) . ' Active' }} • {{ $daysLeft }} day(s) remaining
        </div>
        @endif

        <!-- Monthly / Yearly Switch -->
        <div class="flex items-center justify-center pt-2">
            <div class="inline-flex p-1 rounded-2xl bg-slate-200/80 border border-slate-300/60">
                <button type="button" @click="cycle = 'monthly'" :class="cycle === 'monthly' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600'" class="px-5 py-2 rounded-xl text-xs font-black transition cursor-pointer">Monthly</button>
                <button type="button" @click="cycle = 'yearly'" :class="cycle === 'yearly' ? 'bg-white text-emerald-700 shadow-sm' : 'text-slate-600'" class="px-5 py-2 rounded-xl text-xs font-black transition cursor-pointer">Yearly <span class="ml-1 px-1.5 py-0.5 rounded-md bg-emerald-100 text-emerald-800 text-[10px]">2 Mo Free</span></button>
            </div>
        </div>
    </div>

    <!-- 7-Day Free Pro Trial + Redeem Gift Code Bar -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        @if($trialEnabled && !$user->trial_used && !$user->isOnTrial() && $currentPlanKey !== 'pro')
        <div class="bg-gradient-to-r from-indigo-600 to-violet-600 text-white p-6 rounded-3xl shadow-lg flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <p class="text-[10px] font-black uppercase tracking-wider text-indigo-200">No Payment Required</p>
                <h3 class="text-lg font-black">Try Full Pro Free for {{ $trialDays }} Days</h3>
                <p class="text-xs text-indigo-100 mt-0.5">Unlock unlimited logs, charts, budgets & analytics right now.</p>
            </div>
            <form action="{{ route('plans.trial') }}" method="POST" class="shrink-0">
                @csrf
                <button type="submit" class="px-5 py-3 rounded-2xl bg-white text-indigo-700 font-black text-xs hover:bg-indigo-50 transition shadow cursor-pointer">Start Free Trial 🚀</button>
            </form>
        </div>
        @endif

        <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm {{ (!$trialEnabled || $user->trial_used || $user->isOnTrial() || $currentPlanKey === 'pro') ? 'lg:col-span-2' : '' }}">
            <p class="text-[11px] font-black uppercase tracking-wider text-slate-400 mb-2">🎁 Have a Gift / Redeem Code?</p>
            <form action="{{ route('plans.redeem') }}" method="POST" class="flex flex-col sm:flex-row gap-2.5">
                @csrf
                <input type="text" name="code" required placeholder="e.g. KHC-PRO-30D-X8K2" class="flex-1 px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 font-mono text-xs font-bold uppercase focus:ring-2 focus:ring-indigo-500">
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-slate-900 hover:bg-indigo-600 text-white font-black text-xs transition cursor-pointer shrink-0">Redeem Code</button>
            </form>
        </div>
    </div>

    <!-- Plans Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5 items-stretch">
        @foreach($plans as $key => $plan)
        @php
            $isCurrent = ($currentPlanKey === $key);
            $isFree = ($key === 'free');
            $isPro = ($key === 'pro');
            $yearlyPrice = $plan['price'] * 10;
        @endphp
        <div class="flex flex-col justify-between rounded-[2rem] p-6 border transition hover:-translate-y-1 duration-300
            {{ $isPro ? 'bg-gradient-to-b from-slate-900 via-indigo-950 to-slate-900 text-white border-indigo-700 shadow-xl' : ($isCurrent ? 'bg-white border-emerald-400 ring-2 ring-emerald-400 shadow-lg' : 'bg-white border-slate-200 shadow-sm') }}">
            <div>
                <div class="flex justify-between items-center mb-3">
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase {{ $isPro ? 'bg-amber-400 text-slate-950' : ($key === 'medium' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700') }}">
                        {{ $plan['badge'] }}
                    </span>
                    @if($isCurrent)
                    <span class="text-[10px] font-black text-emerald-500">✓ Active</span>
                    @endif
                </div>

                <h3 class="text-xl font-black {{ $isPro ? 'text-white' : 'text-slate-900' }}">{{ $plan['name'] }}</h3>
                <p class="text-[11px] {{ $isPro ? 'text-indigo-200' : 'text-slate-500' }} mt-0.5">{{ $plan['tagline'] }}</p>

                <div class="flex items-baseline mt-4">
                    <span class="text-3xl font-black {{ $isPro ? 'text-amber-400' : 'text-slate-900' }}" x-text="cycle === 'yearly' && {{ $plan['price'] }} > 0 ? '₹{{ number_format($yearlyPrice) }}' : '{{ $plan['price_formatted'] }}'">{{ $plan['price_formatted'] }}</span>
                    <span class="text-xs font-bold {{ $isPro ? 'text-indigo-200' : 'text-slate-400' }} ml-1" x-text="{{ $plan['price'] }} === 0 ? 'Forever' : (cycle === 'yearly' ? '/year' : '/month')">{{ $plan['period'] }}</span>
                </div>

                <ul class="space-y-2 text-xs font-medium {{ $isPro ? 'text-slate-200' : 'text-slate-700' }} mt-5 mb-6">
                    @foreach($plan['features'] as $feat)
                    <li class="flex items-start gap-2">
                        <span class="{{ $isPro ? 'text-amber-400' : 'text-emerald-600' }} font-black">✓</span>
                        <span class="leading-tight">{{ $feat }}</span>
                    </li>
                    @endforeach
                </ul>
            </div>

            <div>
                @if($isFree)
                    <button type="button" disabled class="w-full py-3 rounded-xl text-xs font-black {{ $isCurrent ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-slate-100 text-slate-400' }}">
                        {{ $isCurrent ? '✓ Active Plan' : 'Included' }}
                    </button>
                @else
                    <form action="{{ route('checkout.create') }}" method="POST" class="space-y-2">
                        @csrf
                        <input type="hidden" name="plan" value="{{ $key }}">
                        <input type="hidden" name="billing_cycle" :value="cycle">
                        <input type="text" name="coupon_code" placeholder="Coupon code (optional)" class="w-full px-3 py-2 rounded-xl text-[11px] font-mono font-bold uppercase {{ $isPro ? 'bg-white/10 border border-white/20 text-white placeholder-indigo-200/70' : 'bg-slate-50 border border-slate-200 text-slate-800' }}">
                        <button type="submit" class="w-full py-3 rounded-xl text-xs font-black transition cursor-pointer shadow-md {{ $isPro ? 'bg-amber-400 hover:bg-amber-300 text-slate-950' : 'bg-indigo-600 hover:bg-indigo-700 text-white' }}">
                            {{ $isCurrent ? 'Renew / Extend via UPI' : 'Pay via FamPay UPI →' }}
                        </button>
                    </form>
                @endif
            </div>
        </div>
        @endforeach
    </div>

    <!-- Recent Payment Requests -->
    @if($recentPayments->isNotEmpty())
    <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm space-y-3">
        <h3 class="font-black text-slate-900 text-base">Your Recent Payment Orders</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="text-[10px] uppercase text-slate-400 border-b border-slate-100">
                    <tr>
                        <th class="py-2 pr-3">Order</th>
                        <th class="py-2 pr-3">Plan</th>
                        <th class="py-2 pr-3">Amount</th>
                        <th class="py-2 pr-3">UTR</th>
                        <th class="py-2 pr-3">Status</th>
                        <th class="py-2 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($recentPayments as $p)
                    <tr>
                        <td class="py-3 pr-3 font-mono font-black text-slate-800">{{ $p->order_code }}</td>
                        <td class="py-3 pr-3 font-bold uppercase">{{ $p->plan }} ({{ $p->billing_cycle }})</td>
                        <td class="py-3 pr-3 font-black">₹{{ number_format($p->amount, 2) }}</td>
                        <td class="py-3 pr-3 font-mono text-slate-500">{{ $p->utr ?? '—' }}</td>
                        <td class="py-3 pr-3">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase {{ $p->status === 'approved' ? 'bg-emerald-100 text-emerald-800' : ($p->status === 'pending' ? 'bg-amber-100 text-amber-800' : ($p->status === 'rejected' ? 'bg-rose-100 text-rose-700' : 'bg-indigo-100 text-indigo-700')) }}">
                                {{ str_replace('_', ' ', $p->status) }}
                            </span>
                        </td>
                        <td class="py-3 text-right">
                            <a href="{{ route('checkout.show', $p->order_code) }}" class="text-indigo-600 font-bold hover:underline">Open →</a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif
</div>
@endsection
