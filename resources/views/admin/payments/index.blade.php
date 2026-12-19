@extends('layouts.admin')

@section('admin-content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-white">FamPay UPI Payment Queue</h1>
            <p class="text-xs text-slate-400 mt-0.5">Verify UTR / screenshots and activate subscriptions in 1 click.</p>
        </div>
        <a href="{{ route('admin.settings') }}" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-bold text-indigo-300 border border-slate-700">⚙️ Edit UPI ID</a>
    </div>

    <!-- Real Verified Revenue Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="saas-card p-5 rounded-2xl">
            <p class="text-[11px] font-bold uppercase text-slate-400">Verified Today</p>
            <p class="text-2xl font-black text-emerald-400 mt-1">₹{{ number_format($revenue['today'], 2) }}</p>
        </div>
        <div class="saas-card p-5 rounded-2xl">
            <p class="text-[11px] font-bold uppercase text-slate-400">Verified This Month</p>
            <p class="text-2xl font-black text-indigo-400 mt-1">₹{{ number_format($revenue['month'], 2) }}</p>
        </div>
        <div class="saas-card p-5 rounded-2xl">
            <p class="text-[11px] font-bold uppercase text-slate-400">All-Time Verified</p>
            <p class="text-2xl font-black text-amber-400 mt-1">₹{{ number_format($revenue['total'], 2) }}</p>
        </div>
    </div>

    <!-- Status Filter Tabs -->
    <div class="flex items-center gap-2 flex-wrap">
        @foreach(['pending' => 'Pending (' . $counts['pending'] . ')', 'approved' => 'Approved (' . $counts['approved'] . ')', 'rejected' => 'Rejected (' . $counts['rejected'] . ')', 'awaiting_proof' => 'Awaiting Proof (' . $counts['awaiting_proof'] . ')', 'all' => 'All'] as $key => $label)
        <a href="{{ route('admin.payments.index', ['status' => $key]) }}" class="px-4 py-2 rounded-xl text-xs font-bold transition {{ $status === $key ? 'bg-indigo-600 text-white' : 'bg-slate-800/80 text-slate-300 hover:bg-slate-700' }}">{{ $label }}</a>
        @endforeach
    </div>

    <!-- Queue List -->
    <div class="space-y-4">
        @forelse($payments as $p)
        @php $dup = $p->isDuplicateUtr(); @endphp
        <div class="saas-card-static p-5 rounded-2xl space-y-4 {{ $dup ? 'border-rose-500/60' : '' }}">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="font-mono font-black text-white text-sm">{{ $p->order_code }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-indigo-500/20 text-indigo-300 border border-indigo-500/30">{{ $p->plan }} · {{ $p->billing_cycle }} ({{ $p->duration_days }}d)</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase {{ $p->status === 'approved' ? 'bg-emerald-500/20 text-emerald-300' : ($p->status === 'pending' ? 'bg-amber-500/20 text-amber-300' : ($p->status === 'rejected' ? 'bg-rose-500/20 text-rose-300' : 'bg-slate-700 text-slate-300')) }}">{{ str_replace('_', ' ', $p->status) }}</span>
                        @if($dup)
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-600 text-white">⚠️ DUPLICATE UTR</span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-300">
                        User: <strong>{{ $p->user->name ?? 'Deleted' }}</strong> ({{ $p->user->email ?? '—' }}) • {{ $p->created_at->diffForHumans() }}
                    </p>
                    <p class="text-xs text-slate-400">
                        UTR: <span class="font-mono font-black text-cyan-300 select-all">{{ $p->utr ?? 'Not submitted yet' }}</span>
                        @if($p->coupon_code) • Coupon: <span class="font-mono text-emerald-300">{{ $p->coupon_code }}</span> @endif
                    </p>
                    @if($p->admin_note)
                    <p class="text-[11px] text-slate-400 italic">Note: {{ $p->admin_note }}</p>
                    @endif
                </div>

                <div class="text-left lg:text-right shrink-0">
                    <p class="text-2xl font-black text-emerald-400">₹{{ number_format($p->amount, 2) }}</p>
                    @if($p->discount_amount > 0)
                    <p class="text-[11px] text-slate-400 line-through">₹{{ number_format($p->original_amount, 2) }}</p>
                    @endif
                </div>
            </div>

            @if($p->screenshot_path)
            <div>
                <a href="{{ asset('storage/' . $p->screenshot_path) }}" target="_blank" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-bold text-cyan-300 border border-slate-700">
                    🖼️ View Payment Screenshot ↗
                </a>
            </div>
            @endif

            @if($p->status !== 'approved')
            <div class="flex flex-col sm:flex-row gap-2 pt-3 border-t border-slate-800">
                <form action="{{ route('admin.payments.approve', $p->id) }}" method="POST" class="flex items-center gap-2">
                    @csrf
                    <input type="number" name="bonus_days" min="0" max="365" value="0" placeholder="+days" title="Bonus days" class="w-20 px-2.5 py-2 rounded-xl bg-slate-900 border border-slate-700 text-xs text-white font-bold">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-black cursor-pointer">✓ Approve & Activate</button>
                </form>
                <form action="{{ route('admin.payments.reject', $p->id) }}" method="POST" class="flex-1 flex items-center gap-2">
                    @csrf
                    <input type="text" name="admin_note" placeholder="Rejection reason (optional)" class="flex-1 px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-xs text-white">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600/80 hover:bg-rose-600 text-white text-xs font-black cursor-pointer">✕ Reject</button>
                </form>
            </div>
            @endif
        </div>
        @empty
        <div class="saas-card-static p-12 rounded-2xl text-center text-slate-400 text-sm">
            No payment orders in this filter right now.
        </div>
        @endforelse
    </div>

    {{ $payments->links() }}
</div>
@endsection
