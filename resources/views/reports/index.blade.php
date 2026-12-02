@extends('layouts.app')

@section('title', 'Laporan Operasional Pengiriman')

@section('content')
<style>
@media print {
    aside, header, footer, form, .no-print {
        display: none !important;
    }
    body, main {
        background: white !important;
        padding: 0 !important;
        margin: 0 !important;
        max-width: 100% !important;
    }
    .print-only {
        display: block !important;
    }
    .print-card {
        border: 1px solid #cbd5e1 !important;
        box-shadow: none !important;
        break-inside: avoid;
    }
    table {
        font-size: 11px !important;
    }
}
.print-only {
    display: none;
}
</style>

<!-- Print Letterhead (Only visible during print) -->
<div class="print-only mb-6 border-b-2 border-slate-800 pb-4">
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-2xl font-black tracking-tight text-slate-900">CargoTrace Global Logistics</h1>
            <p class="text-xs text-slate-600">Platform Visibilitas &amp; Pemantauan Kinerja Rantai Pasok</p>
        </div>
        <div class="text-right text-xs text-slate-600">
            <p><strong>Laporan Resmi Operasional</strong></p>
            <p>Dicetak: {{ now()->translatedFormat('d F Y, H:i') }} WIB</p>
            <p>Oleh: {{ auth()->user()->name }} ({{ strtoupper(auth()->user()->role) }})</p>
        </div>
    </div>
</div>

<!-- Header (Screen) -->
<div class="flex flex-wrap items-center justify-between gap-4 mb-6 no-print">
    <div>
        <h1 class="text-2xl font-bold text-slate-900 flex items-center gap-2">
            <svg class="w-7 h-7 text-sky-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            Laporan Kinerja Pengiriman
        </h1>
        <p class="text-sm text-slate-500">Ringkasan berkala, analisis keterlambatan (delay), dan rekapitulasi kendala logistik.</p>
    </div>
    <div class="flex items-center gap-2.5">
        <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold shadow-sm transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
            </svg>
            Cetak Laporan / PDF
        </button>
        <a href="{{ route('reports.exportCsv', request()->query()) }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
            </svg>
            Ekspor Excel / CSV
        </a>
    </div>
</div>

<!-- Filter Box (Screen) -->
<form method="GET" action="{{ route('reports.index') }}" class="bg-white rounded-2xl border border-sky-200 p-4 mb-6 shadow-sm no-print">
    <div class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3 flex items-center gap-1.5">
        <svg class="w-4 h-4 text-sky-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
        </svg>
        Filter Parameter Laporan
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-3 text-sm">
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Dari Tanggal</label>
            <input type="date" name="start_date" value="{{ $startDate }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Sampai Tanggal</label>
            <input type="date" name="end_date" value="{{ $endDate }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Status Pengiriman</label>
            <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500">
                <option value="">Semua Status</option>
                @foreach($statuses as $st)
                    <option value="{{ $st }}" @selected($status === $st)>{{ $st }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Ekspedisi (Carrier)</label>
            <select name="carrier_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500">
                <option value="">Semua Ekspedisi</option>
                @foreach($carriers as $c)
                    <option value="{{ $c->id }}" @selected((string)$carrierId === (string)$c->id)>{{ $c->name }} ({{ $c->code }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Kondisi Keterlambatan</label>
            <select name="delay_status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500">
                <option value="">Semua Kondisi</option>
                <option value="delayed" @selected($delayFilter === 'delayed')>Terlambat (Delayed)</option>
                <option value="on_time" @selected($delayFilter === 'on_time')>Tepat Waktu (On-Time)</option>
            </select>
        </div>
    </div>
    <div class="mt-4 flex items-center justify-end gap-2">
        <a href="{{ route('reports.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-600 hover:bg-slate-50 text-xs font-semibold">Reset</a>
        <button type="submit" class="px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold shadow-sm">Terapkan Filter</button>
    </div>
</form>

<!-- KPI Cards -->
<div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 mb-6">
    <div class="bg-white rounded-2xl border border-sky-100 p-4 shadow-sm print-card">
        <p class="text-xs text-slate-500 font-medium">Total Pengiriman</p>
        <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $totalShipments }}</p>
        <p class="text-[11px] text-slate-400 mt-0.5">Kargo terdata</p>
    </div>
    <div class="bg-white rounded-2xl border border-emerald-100 p-4 shadow-sm print-card">
        <p class="text-xs text-emerald-700 font-medium">Selesai Tiba</p>
        <p class="text-2xl font-extrabold text-emerald-600 mt-1">{{ $deliveredCount }}</p>
        <p class="text-[11px] text-emerald-600 mt-0.5">Status DELIVERED</p>
    </div>
    <div class="bg-white rounded-2xl border border-rose-100 p-4 shadow-sm print-card">
        <p class="text-xs text-rose-700 font-medium">Terlambat</p>
        <p class="text-2xl font-extrabold text-rose-600 mt-1">{{ $delayedCount }}</p>
        <p class="text-[11px] text-rose-600 mt-0.5">ETA melebihi target</p>
    </div>
    <div class="bg-white rounded-2xl border border-sky-100 p-4 shadow-sm print-card">
        <p class="text-xs text-sky-700 font-medium">Ketepatan Waktu</p>
        <p class="text-2xl font-extrabold text-sky-600 mt-1">{{ $onTimeRate }}%</p>
        <p class="text-[11px] text-sky-600 mt-0.5">On-Time Delivery Rate</p>
    </div>
    <div class="bg-white rounded-2xl border border-amber-100 p-4 shadow-sm print-card">
        <p class="text-xs text-amber-700 font-medium">Rata-rata Delay</p>
        <p class="text-2xl font-extrabold text-amber-600 mt-1">{{ $avgDelayHours }} <span class="text-sm font-semibold">Jam</span></p>
        <p class="text-[11px] text-amber-600 mt-0.5">Pada kargo terlambat</p>
    </div>
    <div class="bg-white rounded-2xl border border-purple-100 p-4 shadow-sm print-card">
        <p class="text-xs text-purple-700 font-medium">Total Kendala</p>
        <p class="text-2xl font-extrabold text-purple-600 mt-1">{{ $totalExceptions }}</p>
        <p class="text-[11px] text-purple-600 mt-0.5">Exception logistik</p>
    </div>
</div>

<!-- Main Table -->
<div class="bg-white rounded-2xl border border-sky-200 overflow-hidden shadow-sm print-card">
    <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
        <div>
            <h2 class="font-bold text-slate-800 text-sm">Daftar Rincian Pengiriman</h2>
            <p class="text-xs text-slate-500">Periode: {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} &ndash; {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }} (Ditemukan: {{ $totalShipments }} kargo)</p>
        </div>
        <span class="text-xs px-2.5 py-1 rounded-full bg-sky-100 text-sky-800 font-semibold no-print">Data Valid</span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-100/80 text-slate-600 uppercase font-bold tracking-wider border-b border-slate-200">
                <tr>
                    <th class="py-3 px-4">No. Pengiriman</th>
                    <th class="py-3 px-3">Pelanggan</th>
                    <th class="py-3 px-3">Ekspedisi</th>
                    <th class="py-3 px-3">Rute (Asal &rarr; Tujuan)</th>
                    <th class="py-3 px-3">Estimasi Tiba (ETA)</th>
                    <th class="py-3 px-3">Status</th>
                    <th class="py-3 px-3">Kondisi Jadwal</th>
                    <th class="py-3 px-3 text-center">Kendala</th>
                    <th class="py-3 px-4 text-right no-print">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-700">
                @forelse($shipments as $s)
                    <tr class="hover:bg-slate-50/80 transition">
                        <td class="py-3 px-4 font-bold text-slate-900 whitespace-nowrap">
                            {{ $s->shipment_number }}
                            <div class="text-[10px] font-normal text-slate-400">{{ $s->cargo_type }} &bull; {{ number_format((float) ($s->total_weight_kg ?? 0)) }} kg</div>
                        </td>
                        <td class="py-3 px-3 whitespace-nowrap">
                            <span class="font-medium text-slate-800">{{ $s->customer?->name ?? 'Umum' }}</span>
                            <div class="text-[10px] text-slate-400">{{ $s->customer?->company_name ?? '-' }}</div>
                        </td>
                        <td class="py-3 px-3 whitespace-nowrap">
                            <span class="font-semibold text-slate-700">{{ $s->carrier?->name }}</span>
                            <div class="text-[10px] text-slate-400">Kode: {{ $s->carrier?->code }}</div>
                        </td>
                        <td class="py-3 px-3 whitespace-nowrap">
                            <span class="text-slate-800">{{ $s->originLocation?->city ?? 'Origin' }}</span>
                            <span class="text-slate-400 mx-1">&rarr;</span>
                            <span class="font-medium text-slate-900">{{ $s->destinationLocation?->city ?? 'Dest' }}</span>
                        </td>
                        <td class="py-3 px-3 whitespace-nowrap">
                            @if($s->estimated_arrival_at)
                                <div class="font-semibold text-slate-800">{{ $s->estimated_arrival_at->format('d M Y, H:i') }}</div>
                                <div class="text-[10px] text-slate-400">Target: {{ $s->expected_arrival_at?->format('d M Y, H:i') ?? '-' }}</div>
                            @else
                                <span class="text-slate-400">-</span>
                            @endif
                        </td>
                        <td class="py-3 px-3 whitespace-nowrap">
                            @php
                                $statusBadge = match($s->current_status) {
                                    'CREATED' => 'bg-slate-100 text-slate-700 border-slate-300',
                                    'BOOKED' => 'bg-blue-50 text-blue-700 border-blue-200',
                                    'PICKED_UP' => 'bg-amber-50 text-amber-700 border-amber-200',
                                    'IN_TRANSIT' => 'bg-sky-50 text-sky-700 border-sky-200',
                                    'OUT_FOR_DELIVERY' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                    'DELIVERED' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    'CANCELLED' => 'bg-rose-50 text-rose-700 border-rose-200',
                                    default => 'bg-slate-100 text-slate-700 border-slate-200',
                                };
                            @endphp
                            <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ $statusBadge }}">
                                {{ $s->current_status }}
                            </span>
                        </td>
                        <td class="py-3 px-3 whitespace-nowrap">
                            @if($s->is_delayed)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-700">
                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                    Terlambat (+{{ $s->delay_hours }}h)
                                </span>
                                @if($s->delay_severity)
                                    <span class="text-[10px] font-semibold text-rose-600 block mt-0.5">Tingkat: {{ $s->delay_severity }}</span>
                                @endif
                            @else
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-700">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    Tepat Waktu
                                </span>
                            @endif
                        </td>
                        <td class="py-3 px-3 text-center whitespace-nowrap">
                            @if($s->exceptions->count() > 0)
                                <span class="inline-flex items-center justify-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800">
                                    {{ $s->exceptions->count() }} Kendala
                                </span>
                            @else
                                <span class="text-slate-400 text-[11px]">&ndash;</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-right whitespace-nowrap no-print">
                            <a href="{{ route('shipments.show', $s) }}" class="px-2.5 py-1 rounded-lg bg-sky-50 text-sky-700 hover:bg-sky-100 font-semibold text-xs transition">
                                Detail &rarr;
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="py-8 text-center text-slate-400">
                            Tidak ada data pengiriman yang cocok dengan filter tanggal atau status di atas.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Print Sign-off Box (Only visible during print) -->
<div class="print-only mt-12 pt-6 border-t border-slate-300">
    <div class="grid grid-cols-3 gap-6 text-center text-xs text-slate-800">
        <div>
            <p class="font-bold">Dibuat Oleh,</p>
            <div class="h-16"></div>
            <p class="font-semibold underline">{{ auth()->user()->name }}</p>
            <p class="text-slate-500">{{ strtoupper(auth()->user()->role) }}</p>
        </div>
        <div>
            <p class="font-bold">Diperiksa Oleh,</p>
            <div class="h-16"></div>
            <p class="font-semibold underline">( &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; )</p>
            <p class="text-slate-500">Supervisor Operasional</p>
        </div>
        <div>
            <p class="font-bold">Disetujui Oleh,</p>
            <div class="h-16"></div>
            <p class="font-semibold underline">( &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; )</p>
            <p class="text-slate-500">Head of Global Logistics</p>
        </div>
    </div>
</div>
@endsection
