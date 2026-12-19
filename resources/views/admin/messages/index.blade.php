@extends('layouts.admin')

@section('admin-content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-black text-white">Support Inbox</h1>
        <p class="text-xs text-slate-400 mt-0.5">All messages submitted from `/contact` are now safely saved here.</p>
    </div>

    <div class="space-y-3">
        @forelse($messages as $m)
        <div class="saas-card-static p-5 rounded-2xl space-y-2 text-xs">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <span class="font-black text-white text-sm">{{ $m->subject ?: 'General Message' }}</span>
                    <span class="ml-2 px-2 py-0.5 rounded-full text-[10px] font-black uppercase {{ $m->status === 'new' ? 'bg-amber-500/20 text-amber-300' : ($m->status === 'resolved' ? 'bg-emerald-500/20 text-emerald-300' : 'bg-slate-700 text-slate-300') }}">{{ $m->status }}</span>
                </div>
                <span class="text-slate-400">{{ $m->created_at->diffForHumans() }}</span>
            </div>
            <p class="text-slate-300">From: <strong>{{ $m->name }}</strong> (<a href="mailto:{{ $m->email }}" class="text-cyan-400 hover:underline">{{ $m->email }}</a>)</p>
            <p class="text-slate-200 bg-slate-900/70 p-3 rounded-xl border border-slate-800 whitespace-pre-line">{{ $m->message }}</p>
            <div class="flex items-center gap-2 pt-2">
                <form action="{{ route('admin.messages.status', $m->id) }}" method="POST">@csrf
                    <input type="hidden" name="status" value="resolved">
                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-emerald-600 text-white font-bold cursor-pointer">✓ Mark Resolved</button>
                </form>
                <form action="{{ route('admin.messages.destroy', $m->id) }}" method="POST">@csrf @method('DELETE')
                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-rose-900/60 text-rose-300 font-bold cursor-pointer">Delete</button>
                </form>
            </div>
        </div>
        @empty
        <div class="saas-card-static p-10 rounded-2xl text-center text-slate-400 text-sm">No support messages yet.</div>
        @endforelse
    </div>

    {{ $messages->links() }}
</div>
@endsection
