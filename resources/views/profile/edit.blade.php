@extends('layouts.app')

@section('content')

@php
    $user = Auth::user();
    $planDetails = $user->plan_details;
    $effectivePlan = $user->effectivePlan();
    $daysLeft = $user->planDaysRemaining();
    $levelInfo = $user->getLevelInfo();
    $refCode = $user->ensureReferralCode();
    $refCount = $user->referrals()->count();

    // Auto-select the right tab after form submission or validation error
    $initialTab = 'overview';
    if ($errors->has('name') || $errors->has('email') || session('status') === 'profile-updated' || session('status') === 'verification-link-sent') {
        $initialTab = 'profile';
    } elseif ($errors->updatePassword->isNotEmpty() || session('status') === 'password-updated') {
        $initialTab = 'security';
    } elseif ($errors->userDeletion->isNotEmpty()) {
        $initialTab = 'danger';
    }
@endphp

<div class="max-w-3xl mx-auto px-1 sm:px-2 pb-16 space-y-5" x-data="{ tab: '{{ $initialTab }}' }">

    <!-- Header -->
    <div class="px-1 flex items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">Account Settings</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Manage your profile, plan, budget, and security.</p>
        </div>
        <a href="{{ route('dashboard') }}" class="hidden sm:inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50 transition">
            ← Dashboard
        </a>
    </div>

    <!-- Account Identity Hero Card -->
    <div class="rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 text-white p-5 sm:p-7 shadow-xl border border-slate-800/80">
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-tr from-indigo-500 to-emerald-400 flex items-center justify-center text-xl sm:text-2xl font-black text-white shadow-lg shrink-0">
                {{ strtoupper(substr($user->name ?? 'U', 0, 1)) }}
            </div>
            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-2 flex-wrap">
                    <h2 class="text-lg sm:text-xl font-black truncate">{{ $user->name }}</h2>
                    @if($user->isAdmin())
                    <span class="px-2 py-0.5 rounded-md bg-cyan-400/20 text-cyan-300 border border-cyan-400/30 text-[10px] font-black uppercase">Admin</span>
                    @endif
                </div>
                <p class="text-xs text-slate-300 truncate mt-0.5">{{ $user->email }}</p>
                <div class="flex items-center gap-2 flex-wrap mt-2">
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase
                        {{ $effectivePlan === 'pro' ? 'bg-amber-400 text-slate-950' : ($effectivePlan === 'medium' ? 'bg-emerald-400 text-slate-950' : ($effectivePlan === 'basic' ? 'bg-indigo-400 text-slate-950' : 'bg-white/15 text-emerald-200')) }}">
                        {{ $user->isOnTrial() ? '🚀 Pro Trial' : $planDetails['name'] }}
                        @if($daysLeft !== null) · {{ $daysLeft }}d left @endif
                    </span>
                    <span class="text-[11px] text-slate-400">Joined {{ $user->created_at?->format('M Y') }}</span>
                </div>
            </div>
        </div>

        <!-- Compact Stats Row -->
        <div class="grid grid-cols-3 gap-2.5 mt-5 pt-5 border-t border-white/10">
            <div class="rounded-2xl bg-white/5 border border-white/10 p-3 text-center">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Streak</p>
                <p class="text-sm sm:text-base font-black text-amber-300 mt-0.5">🔥 {{ $user->streak_count ?? 0 }}d</p>
            </div>
            <div class="rounded-2xl bg-white/5 border border-white/10 p-3 text-center">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Level</p>
                <p class="text-sm sm:text-base font-black text-emerald-300 mt-0.5">Lv {{ $levelInfo['level'] }}</p>
            </div>
            <div class="rounded-2xl bg-white/5 border border-white/10 p-3 text-center">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Referrals</p>
                <p class="text-sm sm:text-base font-black text-indigo-300 mt-0.5">{{ $refCount }}</p>
            </div>
        </div>
    </div>

    <!-- Clean Scrollable Segmented Tabs -->
    <div class="bg-slate-200/70 p-1 rounded-2xl grid grid-cols-4 gap-1 border border-slate-200">
        <button type="button" @click="tab = 'overview'"
                :class="tab === 'overview' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                class="py-2.5 px-2 rounded-xl text-xs font-extrabold transition cursor-pointer whitespace-nowrap">
            Overview
        </button>
        <button type="button" @click="tab = 'profile'"
                :class="tab === 'profile' ? 'bg-white text-indigo-600 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                class="py-2.5 px-2 rounded-xl text-xs font-extrabold transition cursor-pointer whitespace-nowrap">
            Profile
        </button>
        <button type="button" @click="tab = 'security'"
                :class="tab === 'security' ? 'bg-white text-amber-700 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                class="py-2.5 px-2 rounded-xl text-xs font-extrabold transition cursor-pointer whitespace-nowrap">
            Security
        </button>
        <button type="button" @click="tab = 'danger'"
                :class="tab === 'danger' ? 'bg-white text-rose-600 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                class="py-2.5 px-2 rounded-xl text-xs font-extrabold transition cursor-pointer whitespace-nowrap">
            Account
        </button>
    </div>

    <!-- TAB 1: OVERVIEW (Plan, Budget, Referral & Quick Links) -->
    <div x-show="tab === 'overview'" x-transition.opacity class="space-y-4">

        <!-- Subscription Card -->
        <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/90 shadow-sm space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <p class="text-[11px] font-black uppercase tracking-wider text-indigo-600">Membership Plan</p>
                    <div class="flex items-baseline gap-2 mt-1">
                        <h3 class="text-xl font-black text-slate-900">{{ $user->isOnTrial() ? 'Full Pro Trial' : $planDetails['name'] }}</h3>
                        <span class="text-sm font-extrabold text-emerald-600">{{ $planDetails['price_formatted'] }}<span class="text-xs font-semibold text-slate-400">{{ $planDetails['period'] === 'Free Forever' ? '' : '/mo' }}</span></span>
                    </div>
                    <p class="text-xs text-slate-500 mt-1">
                        @if($daysLeft !== null)
                            Expires in <strong class="text-slate-800">{{ $daysLeft }} day(s)</strong>. Renew anytime via FamPay UPI.
                        @else
                            {{ $planDetails['tagline'] }}
                        @endif
                    </p>
                </div>
                <a href="{{ route('plans.show') }}" class="w-full sm:w-auto text-center px-5 py-3 rounded-2xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-black transition shadow-md shadow-indigo-600/20 shrink-0">
                    ⚡ Manage / Upgrade Plan
                </a>
            </div>
        </div>

        <!-- Monthly Budget Goal Card -->
        <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/90 shadow-sm space-y-3">
            <div>
                <h3 class="text-base font-black text-slate-900">Monthly Spending Budget</h3>
                <p class="text-xs text-slate-500 mt-0.5">Used for dashboard pacing alerts and financial health scoring.</p>
            </div>
            <form action="{{ route('budget.update') }}" method="POST" class="flex flex-col sm:flex-row gap-2.5">
                @csrf
                <div class="relative flex-1">
                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 font-bold text-sm">₹</span>
                    <input type="number" name="monthly_budget" value="{{ round($user->monthly_budget ?? 25000) }}" step="500" min="500"
                           class="w-full pl-9 pr-4 py-3 text-base sm:text-sm font-bold rounded-2xl border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                </div>
                <button type="submit" class="w-full sm:w-auto px-6 py-3 rounded-2xl bg-slate-900 hover:bg-indigo-600 text-white text-xs font-black transition cursor-pointer shrink-0">
                    Save Budget
                </button>
            </form>
        </div>

        <!-- Quick Settings & App Links List (Native iOS/Android Style) -->
        <div class="bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden divide-y divide-slate-100">
            <a href="{{ route('referrals.index') }}" class="flex items-center justify-between gap-3 px-5 py-4 hover:bg-slate-50 transition">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="w-10 h-10 rounded-2xl bg-emerald-50 text-emerald-700 flex items-center justify-center text-lg shrink-0">🎁</div>
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-slate-900">Invite & Earn Free Pro</p>
                        <p class="text-[11px] text-slate-500 font-mono truncate">Code: {{ $refCode }}</p>
                    </div>
                </div>
                <span class="text-slate-400 text-lg shrink-0">›</span>
            </a>

            <a href="{{ route('bills.index') }}" class="flex items-center justify-between gap-3 px-5 py-4 hover:bg-slate-50 transition">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="w-10 h-10 rounded-2xl bg-indigo-50 text-indigo-700 flex items-center justify-center text-lg shrink-0">📅</div>
                    <div>
                        <p class="text-sm font-bold text-slate-900">Recurring Bills & EMIs</p>
                        <p class="text-[11px] text-slate-500">Manage monthly subscriptions & reminders</p>
                    </div>
                </div>
                <span class="text-slate-400 text-lg shrink-0">›</span>
            </a>

            <a href="{{ route('goals.index') }}" class="flex items-center justify-between gap-3 px-5 py-4 hover:bg-slate-50 transition">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="w-10 h-10 rounded-2xl bg-amber-50 text-amber-700 flex items-center justify-center text-lg shrink-0">🎯</div>
                    <div>
                        <p class="text-sm font-bold text-slate-900">Savings Goals & Jars</p>
                        <p class="text-[11px] text-slate-500">Track targets for trips, gadgets & savings</p>
                    </div>
                </div>
                <span class="text-slate-400 text-lg shrink-0">›</span>
            </a>

            <a href="{{ route('categories.budgets') }}" class="flex items-center justify-between gap-3 px-5 py-4 hover:bg-slate-50 transition">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="w-10 h-10 rounded-2xl bg-cyan-50 text-cyan-700 flex items-center justify-center text-lg shrink-0">📊</div>
                    <div>
                        <p class="text-sm font-bold text-slate-900">Category-Wise Budgets</p>
                        <p class="text-[11px] text-slate-500">Set monthly spending caps per category</p>
                    </div>
                </div>
                <span class="text-slate-400 text-lg shrink-0">›</span>
            </a>

            <a href="{{ asset('downloads/Kharchify.apk') }}" download="Kharchify.apk" class="flex items-center justify-between gap-3 px-5 py-4 hover:bg-slate-50 transition">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="w-10 h-10 rounded-2xl bg-emerald-50 text-emerald-700 flex items-center justify-center text-lg shrink-0">🤖</div>
                    <div>
                        <p class="text-sm font-bold text-slate-900">Download Android App (v2.0)</p>
                        <p class="text-[11px] text-slate-500">Native APK — zero Chrome popup</p>
                    </div>
                </div>
                <span class="text-slate-400 text-lg shrink-0">›</span>
            </a>

            <a href="{{ route('contact') }}" class="flex items-center justify-between gap-3 px-5 py-4 hover:bg-slate-50 transition">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="w-10 h-10 rounded-2xl bg-slate-100 text-slate-700 flex items-center justify-center text-lg shrink-0">💬</div>
                    <div>
                        <p class="text-sm font-bold text-slate-900">Help & Support</p>
                        <p class="text-[11px] text-slate-500">Contact team, Terms & Privacy Policy</p>
                    </div>
                </div>
                <span class="text-slate-400 text-lg shrink-0">›</span>
            </a>
        </div>

        <!-- Clean Logout Button -->
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-full py-3.5 rounded-2xl bg-white hover:bg-rose-50 text-rose-600 border border-rose-200 font-black text-xs transition cursor-pointer shadow-sm">
                Log Out of Kharchify
            </button>
        </form>
    </div>

    <!-- TAB 2: PROFILE INFORMATION -->
    <div x-show="tab === 'profile'" x-cloak x-transition.opacity class="bg-white rounded-3xl p-5 sm:p-7 border border-slate-200/90 shadow-sm">
        @include('profile.partials.update-profile-information-form')
    </div>

    <!-- TAB 3: SECURITY / PASSWORD -->
    <div x-show="tab === 'security'" x-cloak x-transition.opacity class="bg-white rounded-3xl p-5 sm:p-7 border border-slate-200/90 shadow-sm">
        @include('profile.partials.update-password-form')
    </div>

    <!-- TAB 4: DANGER ZONE / DELETE ACCOUNT -->
    <div x-show="tab === 'danger'" x-cloak x-transition.opacity class="bg-white rounded-3xl p-5 sm:p-7 border border-rose-200/80 shadow-sm">
        @include('profile.partials.delete-user-form')
    </div>

</div>

<style>[x-cloak] { display: none !important; }</style>

@endsection
