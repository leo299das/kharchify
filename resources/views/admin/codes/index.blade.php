@extends('layouts.admin')

@section('admin-content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-black text-white">Coupons & Redeem Gift Codes</h1>
        <p class="text-xs text-slate-400 mt-0.5">Create discount coupons for UPI checkout or bulk-generate prepaid license codes.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Create Coupon -->
        <div class="saas-card-static p-5 rounded-2xl space-y-4">
            <h2 class="text-sm font-black text-indigo-300 uppercase tracking-wider">Create Discount Coupon</h2>
            <form action="{{ route('admin.coupons.store') }}" method="POST" class="grid grid-cols-2 gap-3">
                @csrf
                <input type="text" name="code" required placeholder="Code e.g. LAUNCH50" class="col-span-2 px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-xs text-white font-mono uppercase">
                <select name="type" class="px-3 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-xs text-white">
                    <option value="percent">% Off</option>
                    <option value="flat">₹ Flat Off</option>
                </select>
                <input type="number" name="value" min="1" step="0.01" required placeholder="Value (e.g. 50)" class="px-3 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-xs text-white">
                <select name="plan_scope" class="px-3 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-xs text-white">
                    <option value="">All Plans</option>
                    <option value="basic">Basic Only</option>
                    <option value="medium">Medium Only</option>
                    <option value="pro">Pro Only</option>
                </select>
                <input type="number" name="max_uses" min="1" placeholder="Max uses (optional)" class="px-3 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-xs text-white">
                <input type="date" name="expires_at" class="col-span-2 px-3 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-xs text-white">
                <button type="submit" class="col-span-2 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-black cursor-pointer">+ Create Coupon</button>
            </form>

            <div class="space-y-2 pt-3 border-t border-slate-800">
                @forelse($coupons as $c)
                <div class="p-3 rounded-xl bg-slate-900/80 border border-slate-800 flex items-center justify-between gap-2 text-xs">
                    <div>
                        <span class="font-mono font-black text-white">{{ $c->code }}</span>
                        <span class="text-emerald-400 font-bold ml-2">{{ $c->type === 'flat' ? '₹' . $c->value . ' off' : $c->value . '% off' }}</span>
                        <span class="text-slate-400 ml-2">({{ $c->used_count }}{{ $c->max_uses ? '/' . $c->max_uses : '' }} used)</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <form action="{{ route('admin.coupons.toggle', $c->id) }}" method="POST">@csrf
                            <button type="submit" class="px-2.5 py-1 rounded-lg text-[10px] font-black cursor-pointer {{ $c->is_active ? 'bg-emerald-500/20 text-emerald-300' : 'bg-slate-700 text-slate-300' }}">{{ $c->is_active ? 'Active' : 'Paused' }}</button>
                        </form>
                        <form action="{{ route('admin.coupons.destroy', $c->id) }}" method="POST">@csrf @method('DELETE')
                            <button type="submit" class="text-rose-400 hover:text-rose-300 cursor-pointer">🗑</button>
                        </form>
                    </div>
                </div>
                @empty
                <p class="text-xs text-slate-500 text-center py-3">No coupons yet.</p>
                @endforelse
            </div>
        </div>

        <!-- Generate Redeem Codes -->
        <div class="saas-card-static p-5 rounded-2xl space-y-4">
            <h2 class="text-sm font-black text-amber-300 uppercase tracking-wider">Bulk Generate Redeem Codes</h2>
            <form action="{{ route('admin.redeem-codes.generate') }}" method="POST" class="grid grid-cols-2 gap-3">
                @csrf
                <select name="plan" class="px-3 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-xs text-white">
                    <option value="pro">Full Pro</option>
                    <option value="medium">Medium</option>
                    <option value="basic">Basic</option>
                </select>
                <input type="number" name="duration_days" min="1" max="3650" value="30" required placeholder="Days" class="px-3 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-xs text-white">
                <input type="number" name="quantity" min="1" max="50" value="5" required placeholder="Qty" class="px-3 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-xs text-white">
                <input type="text" name="note" placeholder="Note (e.g. Giveaway)" class="px-3 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-xs text-white">
                <button type="submit" class="col-span-2 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black cursor-pointer">🎁 Generate Codes</button>
            </form>

            <div class="space-y-2 pt-3 border-t border-slate-800 max-h-[380px] overflow-y-auto">
                @forelse($redeemCodes as $rc)
                <div class="p-3 rounded-xl bg-slate-900/80 border border-slate-800 flex items-center justify-between gap-2 text-xs">
                    <div class="min-w-0">
                        <span class="font-mono font-black text-amber-300 select-all">{{ $rc->code }}</span>
                        <p class="text-[11px] text-slate-400">{{ strtoupper($rc->plan) }} · {{ $rc->duration_days }}d {{ $rc->note ? '• ' . $rc->note : '' }}</p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        @if($rc->redeemed_at)
                        <span class="px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 text-[10px] font-bold">Used by {{ $rc->redeemer->name ?? 'User' }}</span>
                        @else
                        <button type="button" onclick="navigator.clipboard.writeText('{{ $rc->code }}'); this.textContent='Copied'" class="px-2 py-1 rounded-lg bg-slate-800 text-slate-200 text-[10px] font-bold cursor-pointer">Copy</button>
                        <form action="{{ route('admin.redeem-codes.destroy', $rc->id) }}" method="POST">@csrf @method('DELETE')
                            <button type="submit" class="text-rose-400 cursor-pointer">🗑</button>
                        </form>
                        @endif
                    </div>
                </div>
                @empty
                <p class="text-xs text-slate-500 text-center py-3">No redeem codes generated yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
