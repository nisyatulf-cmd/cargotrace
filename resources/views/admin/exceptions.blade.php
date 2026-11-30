@extends('layouts.app')

@section('title', 'Kendala')

@section('content')
<div class="mb-5">
    <h1 class="text-2xl font-bold text-slate-900">Pusat Manajemen Kendala</h1>
    <p class="text-sm text-slate-500">Pantau, saring, dan selesaikan seluruh kendala pengiriman secara terpusat.</p>
</div>

<form method="GET" action="{{ route('exceptions.index') }}" class="bg-white rounded-xl border border-slate-200 p-4 mb-5 grid grid-cols-1 md:grid-cols-5 gap-3 text-sm">
    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari no. pengiriman / judul kendala" class="rounded-lg border border-slate-300 px-3 py-2">
    <select name="status" class="rounded-lg border border-slate-300 px-3 py-2">
        <option value="">Semua Status</option>
        @foreach($statuses as $st)
            <option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>{{ $st }}</option>
        @endforeach
    </select>
    <select name="exception_type" class="rounded-lg border border-slate-300 px-3 py-2">
        <option value="">Semua Jenis Kendala</option>
        @foreach($types as $t)
            <option value="{{ $t }}" @selected(($filters['exception_type'] ?? '') === $t)>{{ $t }}</option>
        @endforeach
    </select>
    <select name="severity" class="rounded-lg border border-slate-300 px-3 py-2">
        <option value="">Semua Keparahan</option>
        @foreach($severities as $sev)
            <option value="{{ $sev }}" @selected(($filters['severity'] ?? '') === $sev)>{{ $sev }}</option>
        @endforeach
    </select>
    <div class="flex gap-2">
        <button type="submit" class="flex-1 rounded-lg bg-slate-900 text-white px-3 py-2 font-semibold hover:bg-slate-800">Cari</button>
        <a href="{{ route('exceptions.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-slate-600 hover:bg-slate-100">Reset</a>
    </div>
</form>

<div class="space-y-3">
    @forelse($exceptions as $ex)
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('shipments.show', $ex->shipment_id) }}" class="text-sm font-bold text-sky-700 hover:underline">{{ $ex->shipment->shipment_number }}</a>
                        <span class="font-semibold text-slate-900">{{ $ex->title }}</span>
                        <span class="text-xs px-2 py-0.5 rounded bg-slate-100 text-slate-700">{{ $ex->exception_type }}</span>
                        <span class="text-xs px-2 py-0.5 rounded bg-amber-100 text-amber-800">{{ $ex->severity }}</span>
                    </div>
                    <p class="text-sm text-slate-600 mt-1">{{ $ex->description }}</p>
                    <p class="text-xs text-slate-400 mt-1">
                        Dilaporkan oleh: {{ $ex->reporter->name ?? 'Sistem' }} &bull; Terdeteksi: {{ $ex->detected_at->format('Y-m-d H:i') }}
                        @if($ex->resolved_at)
                            &bull; Selesai: {{ $ex->resolved_at->format('Y-m-d H:i') }} oleh {{ $ex->resolver->name ?? 'Staf' }} ({{ $ex->resolution_notes }})
                        @endif
                    </p>
                </div>
                <span class="text-xs font-bold px-3 py-1 rounded-full {{ $ex->status === 'RESOLVED' ? 'bg-emerald-100 text-emerald-800' : ($ex->status === 'INVESTIGATING' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800') }}">
                    {{ $ex->status }}
                </span>
            </div>

            @if($ex->status !== 'RESOLVED')
                <form method="POST" action="{{ route('exceptions.update', $ex) }}" class="mt-4 pt-3 border-t border-slate-100 flex flex-wrap gap-2 items-center">
                    @csrf
                    @method('PATCH')
                    <select name="status" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                        @if($ex->status === 'OPEN')
                            <option value="INVESTIGATING">INVESTIGATING</option>
                        @endif
                        <option value="RESOLVED">RESOLVED</option>
                    </select>
                    <input type="text" name="resolution_notes" placeholder="Catatan penyelesaian..." class="flex-1 min-w-[200px] rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                    <button type="submit" class="px-4 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800">Perbarui Status</button>
                </form>
            @endif
        </div>
    @empty
        <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-sm text-slate-500">
            Tidak ada data kendala yang sesuai kriteria pencarian.
        </div>
    @endforelse
</div>

<div class="mt-4">{{ $exceptions->links() }}</div>
@endsection
