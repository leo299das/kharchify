@extends('layouts.admin')

@section('admin-content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-black text-white">Admin Audit Logs</h1>
        <p class="text-xs text-slate-400 mt-0.5">Complete trail of approvals, rejections, plan edits, coupons, settings, and moderation actions.</p>
    </div>

    <div class="saas-card-static rounded-2xl overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-900/80 text-[10px] uppercase text-slate-400 border-b border-slate-800">
                <tr>
                    <th class="py-3 px-4">Time</th>
                    <th class="py-3 px-4">Admin</th>
                    <th class="py-3 px-4">Action</th>
                    <th class="py-3 px-4">Details</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/80">
                @forelse($logs as $log)
                <tr>
                    <td class="py-3 px-4 text-slate-400 whitespace-nowrap">{{ $log->created_at->format('d M, H:i') }}</td>
                    <td class="py-3 px-4 font-bold text-white whitespace-nowrap">{{ $log->admin->name ?? 'System' }}</td>
                    <td class="py-3 px-4 font-mono text-indigo-300 whitespace-nowrap">{{ $log->action }}</td>
                    <td class="py-3 px-4 text-slate-300">{{ $log->details }}</td>
                </tr>
                @empty
                <tr><td colspan="4" class="py-8 text-center text-slate-500">No admin actions logged yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $logs->links() }}
</div>
@endsection
