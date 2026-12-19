@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto px-2 pb-16 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-6 rounded-3xl border border-slate-200 shadow-sm">
        <div>
            <h1 class="text-2xl font-black text-slate-900">📅 Recurring Bills & EMIs</h1>
            <p class="text-xs text-slate-500 mt-1">Never miss Netflix, Wi-Fi, rent, recharge, or EMI due dates. One tap marks paid & logs the expense.</p>
        </div>
        <div class="px-5 py-3 rounded-2xl bg-indigo-50 border border-indigo-200 text-right shrink-0">
            <p class="text-[10px] font-black uppercase text-indigo-600">Est. Monthly Fixed</p>
            <p class="text-xl font-black text-indigo-900">₹{{ number_format($monthlyTotal) }}</p>
        </div>
    </div>

    <!-- Add Bill Form -->
    <form action="{{ route('bills.store') }}" method="POST" class="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
        @csrf
        <div class="lg:col-span-2">
            <label class="block text-[11px] font-black text-slate-600 mb-1">Bill Title *</label>
            <input type="text" name="title" required placeholder="e.g. Wi-Fi, Netflix, Rent" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold bg-slate-50">
        </div>
        <div>
            <label class="block text-[11px] font-black text-slate-600 mb-1">Amount (₹) *</label>
            <input type="number" name="amount" step="0.01" min="1" required placeholder="499" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold bg-slate-50">
        </div>
        <div>
            <label class="block text-[11px] font-black text-slate-600 mb-1">Frequency</label>
            <select name="frequency" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs font-bold bg-slate-50">
                <option value="monthly">Monthly</option>
                <option value="weekly">Weekly</option>
                <option value="yearly">Yearly</option>
            </select>
        </div>
        <div>
            <label class="block text-[11px] font-black text-slate-600 mb-1">Next Due Date *</label>
            <input type="date" name="next_due_date" required value="{{ now()->addDays(7)->toDateString() }}" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs font-bold bg-slate-50">
        </div>
        <div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-indigo-600 text-white text-xs font-black transition cursor-pointer">+ Add Bill</button>
        </div>
    </form>

    <!-- Bills List -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @forelse($bills as $bill)
        @php
            $days = $bill->daysUntilDue();
            $badgeClass = $days < 0 ? 'bg-rose-100 text-rose-700' : ($days <= 3 ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800');
            $badgeText = $days < 0 ? abs($days) . 'd Overdue' : ($days === 0 ? 'Due Today!' : 'In ' . $days . 'd');
        @endphp
        <div class="bg-white p-5 rounded-3xl border border-slate-200 shadow-sm flex flex-col justify-between gap-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="font-black text-slate-900 text-base">{{ $bill->title }}</h3>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black {{ $badgeClass }}">{{ $badgeText }}</span>
                    </div>
                    <p class="text-xs text-slate-500 mt-1">{{ ucfirst($bill->frequency) }} • Due {{ $bill->next_due_date->format('d M Y') }} • {{ $bill->payment_method }}</p>
                </div>
                <p class="text-xl font-black text-slate-900 shrink-0">₹{{ number_format($bill->amount, 2) }}</p>
            </div>
            <div class="flex items-center gap-2 pt-3 border-t border-slate-100">
                <form action="{{ route('bills.paid', $bill->id) }}" method="POST" class="flex-1">
                    @csrf
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black transition cursor-pointer">✓ Mark Paid & Log Expense</button>
                </form>
                <form action="{{ route('bills.destroy', $bill->id) }}" method="POST" onsubmit="return confirm('Delete this bill?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="px-3 py-2.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-bold cursor-pointer">🗑</button>
                </form>
            </div>
        </div>
        @empty
        <div class="md:col-span-2 bg-white p-12 rounded-3xl border border-dashed border-slate-300 text-center text-slate-400">
            <p class="text-3xl mb-2">📅</p>
            <p class="font-bold text-slate-600 text-sm">No recurring bills added yet.</p>
            <p class="text-xs mt-1">Add your rent, Wi-Fi, Netflix, or mobile recharge above.</p>
        </div>
        @endforelse
    </div>
</div>
@endsection
