@extends('layouts.app')

@section('title', 'Dasbor')

@section('content')
<!-- Hero Banner Biru Langit -->
<div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-sky-500 via-sky-400 to-cyan-400 text-white p-6 sm:p-7 shadow-lg shadow-sky-200 mb-6">
    <div class="pointer-events-none absolute -right-10 -top-10 h-44 w-44 rounded-full bg-white/15 blur-2xl"></div>
    <div class="pointer-events-none absolute right-24 -bottom-12 h-36 w-36 rounded-full bg-cyan-200/20 blur-xl"></div>

    <div class="relative flex flex-wrap items-center justify-between gap-4">
        <div>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/20 text-xs font-semibold tracking-wide text-white mb-2">
                <span class="h-2 w-2 rounded-full bg-emerald-300 animate-pulse"></span>
                Pemantauan Logistik Langsung
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Dasbor Operasional</h1>
            <p class="mt-1.5 text-xs sm:text-sm text-sky-50">
                Ringkasan pengiriman, pemantauan keterlambatan, dan pengelolaan kendala logistik global.
            </p>
        </div>
        @if(auth()->user()->isOperator())
            <a href="{{ route('shipments.create') }}" class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-white text-sky-700 hover:bg-sky-50 text-sm font-bold shadow-md transition hover:-translate-y-0.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                <span>Buat Pengiriman</span>
            </a>
        @endif
    </div>
</div>

<!-- Bento KPI Grid (4 x 2, Luas & Estetik) -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="rounded-2xl bg-gradient-to-br from-sky-500 to-sky-600 text-white p-5 shadow-md shadow-sky-200/70 transition hover:-translate-y-0.5">
        <div class="flex items-center justify-between">
            <p class="text-xs font-semibold uppercase tracking-wider text-sky-100">Total Pengiriman</p>
            <span class="p-2 rounded-xl bg-white/20">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10"/></svg>
            </span>
        </div>
        <p class="text-3xl font-extrabold mt-3">{{ $metrics['kpis']['total_shipments'] }}</p>
        <p class="text-xs text-sky-100 mt-1">Seluruh kargo terdaftar</p>
    </div>

    <div class="rounded-2xl bg-white/95 backdrop-blur border border-sky-200/80 p-5 shadow-sm transition hover:-translate-y-0.5">
        <div class="flex items-center justify-between">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Dalam Perjalanan</p>
            <span class="p-2 rounded-xl bg-sky-100 text-sky-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            </span>
        </div>
        <p class="text-3xl font-extrabold text-sky-600 mt-3">{{ $metrics['kpis']['in_transit'] }}</p>
        <p class="text-xs text-slate-400 mt-1">Status IN_TRANSIT aktif</p>
    </div>

    <div class="rounded-2xl bg-white/95 backdrop-blur border border-sky-200/80 p-5 shadow-sm transition hover:-translate-y-0.5">
        <div class="flex items-center justify-between">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Sudah Tiba</p>
            <span class="p-2 rounded-xl bg-emerald-100 text-emerald-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            </span>
        </div>
        <p class="text-3xl font-extrabold text-emerald-600 mt-3">{{ $metrics['kpis']['delivered'] }}</p>
        <p class="text-xs text-slate-400 mt-1">Selesai terkirim (DELIVERED)</p>
    </div>

    <div class="rounded-2xl bg-white/95 backdrop-blur border border-sky-200/80 p-5 shadow-sm transition hover:-translate-y-0.5">
        <div class="flex items-center justify-between">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Terlambat</p>
            <span class="p-2 rounded-xl bg-amber-100 text-amber-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </span>
        </div>
        <p class="text-3xl font-extrabold text-amber-600 mt-3">{{ $metrics['kpis']['delayed'] }}</p>
        <p class="text-xs text-slate-400 mt-1">ETA melewati Expected Arrival</p>
    </div>

    <div class="rounded-2xl bg-white/95 backdrop-blur border border-sky-200/80 p-5 shadow-sm transition hover:-translate-y-0.5">
        <div class="flex items-center justify-between">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Kendala Aktif</p>
            <span class="p-2 rounded-xl bg-rose-100 text-rose-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.65 18.5h16.7a1 1 0 00.86-1.5l-7.5-13a1 1 0 00-1.72 0z"/></svg>
            </span>
        </div>
        <p class="text-3xl font-extrabold text-rose-600 mt-3">{{ $metrics['kpis']['open_exceptions'] }}</p>
        <p class="text-xs text-slate-400 mt-1">Status OPEN / INVESTIGATING</p>
    </div>

    <div class="rounded-2xl bg-white/95 backdrop-blur border border-sky-200/80 p-5 shadow-sm transition hover:-translate-y-0.5">
        <div class="flex items-center justify-between">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Rasio Terlambat</p>
            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-sky-100 text-sky-700">Terlambat</span>
        </div>
        <p class="text-3xl font-extrabold text-sky-700 mt-3">{{ $metrics['kpis']['delay_rate_percent'] }}%</p>
        <div class="mt-2 h-1.5 w-full rounded-full bg-sky-100 overflow-hidden">
            <div class="h-full rounded-full bg-sky-500" style="width: {{ min(100, $metrics['kpis']['delay_rate_percent']) }}%"></div>
        </div>
    </div>

    <div class="rounded-2xl bg-white/95 backdrop-blur border border-sky-200/80 p-5 shadow-sm transition hover:-translate-y-0.5">
        <div class="flex items-center justify-between">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Rasio Kendala</p>
            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-700">Kendala</span>
        </div>
        <p class="text-3xl font-extrabold text-rose-600 mt-3">{{ $metrics['kpis']['exception_rate_percent'] }}%</p>
        <div class="mt-2 h-1.5 w-full rounded-full bg-rose-100 overflow-hidden">
            <div class="h-full rounded-full bg-rose-500" style="width: {{ min(100, $metrics['kpis']['exception_rate_percent']) }}%"></div>
        </div>
    </div>

    <div class="rounded-2xl bg-gradient-to-br from-cyan-500 to-sky-500 text-white p-5 shadow-md shadow-cyan-200/70 transition hover:-translate-y-0.5">
        <div class="flex items-center justify-between">
            <p class="text-xs font-semibold uppercase tracking-wider text-sky-50">Ketepatan Waktu</p>
            <span class="p-2 rounded-xl bg-white/20">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </span>
        </div>
        <p class="text-3xl font-extrabold mt-3">{{ $metrics['kpis']['on_time_delivery_rate_percent'] }}%</p>
        <p class="text-xs text-sky-50 mt-1">Tingkat Pengiriman Tepat Waktu</p>
    </div>
</div>

<!-- Grafik Analitik -->
<div class="grid grid-cols-1 lg:grid-cols-5 gap-6 mb-6">
    <div class="lg:col-span-2 bg-white/95 rounded-2xl border border-sky-200/80 overflow-hidden shadow-sm">
        <div class="px-5 py-4 bg-gradient-to-r from-sky-50 to-cyan-50 border-b border-sky-100 flex items-center justify-between">
            <h2 class="text-sm font-bold text-sky-900">Pengiriman per Status</h2>
            <span class="text-[11px] font-medium text-sky-600">Data Langsung</span>
        </div>
        <div class="p-5 h-64 flex items-center justify-center">
            <canvas id="statusChart"></canvas>
        </div>
    </div>
    <div class="lg:col-span-3 bg-white/95 rounded-2xl border border-sky-200/80 overflow-hidden shadow-sm">
        <div class="px-5 py-4 bg-gradient-to-r from-sky-50 to-cyan-50 border-b border-sky-100 flex items-center justify-between">
            <h2 class="text-sm font-bold text-sky-900">Pengiriman per Ekspedisi</h2>
            <span class="text-[11px] font-medium text-sky-600">Distribusi Armada</span>
        </div>
        <div class="p-5 h-64 flex items-center justify-center">
            <canvas id="carrierChart"></canvas>
        </div>
    </div>
</div>

<!-- Daftar Terbaru -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white/95 rounded-2xl border border-sky-200/80 overflow-hidden shadow-sm">
        <div class="px-5 py-4 bg-gradient-to-r from-sky-50 to-cyan-50 border-b border-sky-100 flex items-center justify-between">
            <h2 class="text-sm font-bold text-sky-900">Pengiriman Terbaru</h2>
            <a href="{{ route('shipments.index') }}" class="text-xs font-bold text-sky-600 hover:underline">Lihat semua &rarr;</a>
        </div>
        <div class="divide-y divide-sky-100">
            @forelse($metrics['recent_shipments'] as $shipment)
                <a href="{{ route('shipments.show', $shipment) }}" class="block px-5 py-3.5 hover:bg-sky-50/70 transition">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-sm text-sky-800">{{ $shipment->shipment_number }}</span>
                            <span class="px-2 py-0.5 rounded-md bg-sky-50 border border-sky-200 text-[11px] font-semibold text-sky-700">{{ $shipment->originLocation->code }} &rarr; {{ $shipment->destinationLocation->code }}</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            @if($shipment->is_delayed)
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800">TERLAMBAT ({{ $shipment->delay_severity }})</span>
                            @endif
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-sky-100 text-sky-800">{{ $shipment->current_status }}</span>
                        </div>
                    </div>
                    <p class="text-xs text-slate-500 mt-1">{{ $shipment->carrier->name }} &bull; Posisi Terkini: {{ $shipment->current_location_name ?? 'Asal' }}</p>
                </a>
            @empty
                <p class="px-5 py-6 text-sm text-slate-500">Belum ada data pengiriman.</p>
            @endforelse
        </div>
    </div>

    <div class="bg-white/95 rounded-2xl border border-sky-200/80 overflow-hidden shadow-sm">
        <div class="px-5 py-4 bg-gradient-to-r from-sky-50 to-cyan-50 border-b border-sky-100 flex items-center justify-between">
            <h2 class="text-sm font-bold text-sky-900">Kendala Terbaru</h2>
            @if(auth()->user()->isStaff())
                <a href="{{ route('exceptions.index') }}" class="text-xs font-bold text-sky-600 hover:underline">Kelola semua &rarr;</a>
            @endif
        </div>
        <div class="divide-y divide-sky-100">
            @forelse($metrics['recent_exceptions'] as $ex)
                <a href="{{ route('shipments.show', $ex->shipment_id) }}" class="block px-5 py-3.5 hover:bg-sky-50/70 transition">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-semibold text-sm text-slate-900">{{ $ex->title }}</span>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $ex->status === 'RESOLVED' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                            {{ $ex->status }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-1">
                        {{ $ex->shipment->shipment_number }} &bull; {{ $ex->exception_type }} &bull; Tingkat: {{ $ex->severity }}
                    </p>
                </a>
            @empty
                <p class="px-5 py-6 text-sm text-slate-500">Belum ada kendala aktif maupun riwayat kendala.</p>
            @endforelse
        </div>
    </div>
</div>

@push('scripts')
<script>
const statusData = @json($metrics['charts']['by_status']);
const carrierData = @json($metrics['charts']['by_carrier']);

new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    data: {
        labels: Object.keys(statusData),
        datasets: [{
            data: Object.values(statusData),
            backgroundColor: ['#0ea5e9', '#38bdf8', '#06b6d4', '#7dd3fc', '#10b981', '#f59e0b', '#f43f5e'],
            borderWidth: 2,
            borderColor: '#ffffff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '66%',
        plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 12 } } }
    }
});

new Chart(document.getElementById('carrierChart'), {
    type: 'bar',
    data: {
        labels: Object.keys(carrierData),
        datasets: [{
            label: 'Jumlah Pengiriman',
            data: Object.values(carrierData),
            backgroundColor: '#38bdf8',
            hoverBackgroundColor: '#0ea5e9',
            borderRadius: 8,
            maxBarThickness: 44
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#e0f2fe' } },
            x: { grid: { display: false } }
        }
    }
});
</script>
@endpush
@endsection
