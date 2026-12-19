@extends('layouts.admin')

@section('admin-content')
<div class="max-w-3xl space-y-6">
    <div>
        <h1 class="text-2xl font-black text-white">FamPay UPI & App Settings</h1>
        <p class="text-xs text-slate-400 mt-0.5">Configure your receiving UPI ID, WhatsApp number, free trial, and referral rewards live.</p>
    </div>

    <form action="{{ route('admin.settings.save') }}" method="POST" class="saas-card-static p-6 rounded-2xl space-y-5">
        @csrf
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-300 mb-1.5">FamPay / UPI ID *</label>
                <input type="text" name="upi_id" value="{{ $settings['upi_id'] }}" required placeholder="yourname@fam" class="w-full px-4 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-sm text-white font-mono">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-300 mb-1.5">Payee Display Name *</label>
                <input type="text" name="upi_payee_name" value="{{ $settings['upi_payee_name'] }}" required placeholder="Kharchify" class="w-full px-4 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-sm text-white">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-slate-300 mb-1.5">WhatsApp Support Number (with country code)</label>
                <input type="text" name="whatsapp_number" value="{{ $settings['whatsapp_number'] }}" placeholder="+919209571683" class="w-full px-4 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-sm text-white font-mono">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-300 mb-1.5">Free Pro Trial Days *</label>
                <input type="number" name="trial_days" value="{{ $settings['trial_days'] }}" min="1" max="90" required class="w-full px-4 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-sm text-white">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-300 mb-1.5">Referral Reward (Free Pro Days) *</label>
                <input type="number" name="referral_reward_days" value="{{ $settings['referral_reward_days'] }}" min="0" max="90" required class="w-full px-4 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-sm text-white">
            </div>
        </div>

        <label class="flex items-center gap-3 text-xs font-bold text-slate-200 cursor-pointer">
            <input type="checkbox" name="trial_enabled" value="1" {{ $settings['trial_enabled'] === '1' ? 'checked' : '' }} class="rounded bg-slate-900 border-slate-600 text-indigo-600">
            Enable 1-click Free Pro Trial for new users
        </label>

        <button type="submit" class="px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-black cursor-pointer">Save Settings ✓</button>
    </form>
</div>
@endsection
