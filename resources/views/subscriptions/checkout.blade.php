@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto px-2 pb-16 space-y-6">
    <div class="flex items-center justify-between gap-3">
        <div>
            <a href="{{ route('plans.show') }}" class="text-xs font-bold text-indigo-600 hover:underline">← Back to Plans</a>
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 mt-1">Pay via UPI (0% Fee)</h1>
            <p class="text-xs sm:text-sm text-slate-500">Order <span class="font-mono font-black text-slate-800">{{ $payment->order_code }}</span> • Direct FamPay UPI verification</p>
        </div>
        <span class="px-3 py-1.5 rounded-full text-xs font-black uppercase border
            {{ $payment->status === 'approved' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($payment->status === 'pending' ? 'bg-amber-50 text-amber-800 border-amber-200' : ($payment->status === 'rejected' ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-indigo-50 text-indigo-700 border-indigo-200')) }}">
            {{ str_replace('_', ' ', $payment->status) }}
        </span>
    </div>

    @if($payment->status === 'approved')
    <div class="bg-emerald-50 border border-emerald-200 rounded-3xl p-8 text-center space-y-3">
        <div class="text-5xl">🎉</div>
        <h2 class="text-2xl font-black text-emerald-900">Plan Activated!</h2>
        <p class="text-sm text-emerald-700">Your <strong>{{ strtoupper($payment->plan) }}</strong> plan ({{ $payment->duration_days }} days) is active. {{ $payment->admin_note }}</p>
        <a href="{{ route('dashboard') }}" class="inline-flex items-center px-6 py-3 rounded-2xl bg-emerald-600 text-white font-black text-sm hover:bg-emerald-700 transition">Go to Dashboard →</a>
    </div>
    @else
        @if($payment->status === 'rejected')
        <div class="bg-rose-50 border border-rose-200 rounded-2xl p-4 text-xs font-bold text-rose-800">
            <strong>Previous submission rejected:</strong> {{ $payment->admin_note }} — Please verify your UTR and submit again below.
        </div>
        @elseif($payment->status === 'pending')
        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 text-xs font-bold text-amber-900 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                ⏳ <strong>Verification Pending</strong> — UTR <span class="font-mono">{{ $payment->utr }}</span> received! We usually verify and activate quickly.
            </div>
            <a href="{{ $waUrl }}" target="_blank" class="px-4 py-2 rounded-xl bg-[#25D366] text-white font-black text-xs shrink-0 text-center">Speed up on WhatsApp</a>
        </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Step 1: Scan or Open UPI App -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-black uppercase tracking-wider text-indigo-600">Step 1 · Scan & Pay</span>
                    <span class="text-xs font-bold text-slate-400">{{ ucfirst($payment->billing_cycle) }}</span>
                </div>

                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold text-slate-500">{{ strtoupper($payment->plan) }} Plan ({{ $payment->duration_days }} days)</p>
                        @if($payment->discount_amount > 0)
                        <p class="text-[11px] text-emerald-600 font-bold">Coupon {{ $payment->coupon_code }} saved ₹{{ number_format($payment->discount_amount, 2) }}</p>
                        @endif
                    </div>
                    <div class="text-right">
                        <p class="text-2xl font-black text-slate-900">₹{{ number_format($payment->amount, 2) }}</p>
                        @if($payment->discount_amount > 0)
                        <p class="text-[11px] text-slate-400 line-through">₹{{ number_format($payment->original_amount, 2) }}</p>
                        @endif
                    </div>
                </div>

                <!-- Dynamic UPI QR Code -->
                <div class="flex flex-col items-center p-4 rounded-2xl bg-white border-2 border-dashed border-indigo-200">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=220x220&data={{ urlencode($upiUri) }}" alt="UPI QR Code" class="w-48 h-48 rounded-xl">
                    <p class="text-[11px] font-bold text-slate-500 mt-3 text-center">Scan with FamApp, GPay, PhonePe, or Paytm</p>
                    <p class="text-xs font-mono font-black text-slate-900 mt-1 select-all bg-slate-100 px-3 py-1 rounded-lg">{{ $upiId }}</p>
                </div>

                <a href="{{ $upiUri }}" class="w-full py-3.5 rounded-2xl bg-indigo-600 hover:bg-indigo-700 text-white font-black text-sm flex items-center justify-center gap-2 shadow-lg shadow-indigo-600/20 transition">
                    <span>⚡ Open UPI App (Pay ₹{{ number_format($payment->amount, 2) }})</span>
                </a>
                <p class="text-[11px] text-slate-400 text-center">Include note <strong>{{ $payment->order_code }}</strong> for instant matching.</p>
            </div>

            <!-- Step 2: Submit UTR Proof -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm space-y-4">
                <span class="text-xs font-black uppercase tracking-wider text-emerald-600">Step 2 · Submit UTR Proof</span>
                <p class="text-xs text-slate-500">After paying, enter your 12-digit UTR / Reference ID from FamApp/GPay/PhonePe. Screenshot is optional but speeds up verification.</p>

                <form action="{{ route('checkout.proof', $payment->order_code) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-black text-slate-700 mb-1.5">12-Digit UTR / Transaction ID *</label>
                        <input type="text" name="utr" value="{{ old('utr', $payment->utr) }}" required
                               placeholder="e.g. 435612349876"
                               class="w-full px-4 py-3 rounded-2xl border border-slate-200 bg-slate-50 font-mono text-sm font-bold focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                        @error('utr')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-xs font-black text-slate-700 mb-1.5">Payment Screenshot (Optional)</label>
                        <input type="file" name="screenshot" accept="image/*"
                               class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:bg-indigo-50 file:text-indigo-700 file:font-bold hover:file:bg-indigo-100">
                        @error('screenshot')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <button type="submit" class="w-full py-3.5 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-sm shadow-lg shadow-emerald-600/20 transition cursor-pointer">
                        {{ $payment->status === 'pending' ? 'Update Proof' : 'Submit for Verification ✓' }}
                    </button>
                </form>

                <div class="pt-3 border-t border-slate-100">
                    <a href="{{ $waUrl }}" target="_blank" class="w-full py-2.5 rounded-xl bg-[#25D366]/10 hover:bg-[#25D366]/20 text-emerald-800 font-bold text-xs flex items-center justify-center gap-2 transition">
                        <span>💬 Notify Admin on WhatsApp</span>
                    </a>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
