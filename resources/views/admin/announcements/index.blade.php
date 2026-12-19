@extends('layouts.admin')

@section('admin-content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-black text-white">In-App Announcements Broadcast</h1>
        <p class="text-xs text-slate-400 mt-0.5">Show promo offers, launch alerts, or feature updates as a live top banner inside Kharchify.</p>
    </div>

    <form action="{{ route('admin.announcements.store') }}" method="POST" class="saas-card-static p-5 rounded-2xl grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        @csrf
        <input type="text" name="title" required placeholder="Banner Title (e.g. Launch Offer)" class="lg:col-span-2 px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-xs text-white">
        <select name="style" class="px-3 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-xs text-white">
            <option value="indigo">Indigo</option>
            <option value="emerald">Emerald</option>
            <option value="amber">Amber</option>
            <option value="rose">Rose</option>
        </select>
        <select name="audience" class="px-3 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-xs text-white">
            <option value="all">All Users</option>
            <option value="free">Free Users Only</option>
            <option value="paid">Paid Users Only</option>
        </select>
        <input type="text" name="message" required placeholder="Banner message..." class="sm:col-span-2 lg:col-span-4 px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-xs text-white">
        <input type="text" name="cta_text" placeholder="Button text (optional)" class="px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-xs text-white">
        <input type="text" name="cta_url" placeholder="Button URL (e.g. /choose-plan)" class="px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-xs text-white">
        <input type="date" name="expires_at" class="px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-xs text-white">
        <button type="submit" class="py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-black cursor-pointer">📢 Publish Banner</button>
    </form>

    <div class="space-y-3">
        @forelse($announcements as $a)
        <div class="saas-card-static p-4 rounded-2xl flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
            <div>
                <div class="flex items-center gap-2">
                    <span class="font-black text-white">{{ $a->title }}</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-800 text-slate-300 uppercase">{{ $a->audience }}</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black {{ $a->is_active ? 'bg-emerald-500/20 text-emerald-300' : 'bg-slate-700 text-slate-400' }}">{{ $a->is_active ? 'LIVE' : 'PAUSED' }}</span>
                </div>
                <p class="text-slate-400 mt-1">{{ $a->message }}</p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <form action="{{ route('admin.announcements.toggle', $a->id) }}" method="POST">@csrf
                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-slate-800 text-slate-200 font-bold cursor-pointer">{{ $a->is_active ? 'Pause' : 'Activate' }}</button>
                </form>
                <form action="{{ route('admin.announcements.destroy', $a->id) }}" method="POST">@csrf @method('DELETE')
                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-rose-900/60 text-rose-300 font-bold cursor-pointer">Delete</button>
                </form>
            </div>
        </div>
        @empty
        <p class="text-center text-slate-500 text-xs py-6">No announcements yet.</p>
        @endforelse
    </div>
</div>
@endsection
