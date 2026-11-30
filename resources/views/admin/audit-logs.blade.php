@extends('layouts.app')

@section('title', 'Log Audit')

@section('content')
<div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Log Audit Aktivitas Sistem</h1>
            <p class="text-xs text-slate-500">Catatan permanen untuk aktivitas login, pengiriman, pelacakan, kendala, dan perubahan pengaturan.</p>
        </div>
        <form method="GET" action="{{ route('admin.audit-logs') }}" class="flex flex-wrap gap-2 text-xs">
            <input type="text" name="action" value="{{ $filters['action'] ?? '' }}" placeholder="Cari aksi (misal: SHIPMENT)" class="rounded-lg border border-slate-300 px-3 py-1.5">
            <select name="user_id" class="rounded-lg border border-slate-300 px-3 py-1.5">
                <option value="">Semua Pengguna</option>
                @foreach($users as $u)
                    <option value="{{ $u->id }}" @selected((string)($filters['user_id'] ?? '') === (string)$u->id)>{{ $u->name }} ({{ $u->role }})</option>
                @endforeach
            </select>
            <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white font-semibold">Cari</button>
            <a href="{{ route('admin.audit-logs') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-600">Reset</a>
        </form>
    </div>
    <table class="min-w-full divide-y divide-slate-200 text-xs">
        <thead class="bg-slate-50 uppercase text-slate-500">
            <tr>
                <th class="px-4 py-3 text-left">Waktu</th>
                <th class="px-4 py-3 text-left">Pelaku</th>
                <th class="px-4 py-3 text-left">Aksi</th>
                <th class="px-4 py-3 text-left">Entitas</th>
                <th class="px-4 py-3 text-left">Perubahan</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @foreach($logs as $log)
                <tr>
                    <td class="px-4 py-3 text-slate-500 whitespace-nowrap">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                    <td class="px-4 py-3">{{ $log->user ? "{$log->user->name} ({$log->user->role})" : 'Sistem' }}</td>
                    <td class="px-4 py-3 font-semibold text-slate-800">{{ $log->action }}</td>
                    <td class="px-4 py-3">{{ class_basename($log->entity_type) }} #{{ $log->entity_id ?? '—' }}</td>
                    <td class="px-4 py-3 font-mono text-[11px] text-slate-600 max-w-md truncate">{{ json_encode($log->new_values) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <div class="p-4">{{ $logs->links() }}</div>
</div>
@endsection
