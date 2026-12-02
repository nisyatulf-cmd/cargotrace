@extends('layouts.app')

@section('title', 'Pengiriman')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-5">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Daftar Pengiriman</h1>
        <p class="text-sm text-slate-500">Cari, saring, dan pantau posisi serta rute pengiriman kargo langsung melalui peta.</p>
    </div>
    @if(auth()->user()->isStaff())
        <a href="{{ route('shipments.create') }}" class="px-4 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-sm font-semibold shadow-sm">
            + Buat Pengiriman
        </a>
    @endif
</div>

<form method="GET" action="{{ route('shipments.index') }}" class="bg-white rounded-2xl border border-sky-200 p-4 mb-5 grid grid-cols-1 md:grid-cols-4 lg:grid-cols-6 gap-3 text-sm shadow-sm">
    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="No. Resi / jenis kargo / lokasi"
        class="rounded-lg border border-slate-300 px-3 py-2 lg:col-span-2">

    <select name="status" class="rounded-lg border border-slate-300 px-3 py-2">
        <option value="">Semua Status</option>
        @foreach($statuses as $st)
            <option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>{{ $st }}</option>
        @endforeach
    </select>

    <select name="carrier_id" class="rounded-lg border border-slate-300 px-3 py-2">
        <option value="">Semua Ekspedisi</option>
        @foreach($carriers as $c)
            <option value="{{ $c->id }}" @selected((string)($filters['carrier_id'] ?? '') === (string)$c->id)>{{ $c->name }}</option>
        @endforeach
    </select>

    <select name="carrier_mode" class="rounded-lg border border-slate-300 px-3 py-2">
        <option value="">Semua Jalur Rute</option>
        @foreach($modes as $modeKey => $modeLabel)
            <option value="{{ $modeKey }}" @selected(($filters['carrier_mode'] ?? '') === $modeKey)>{{ $modeLabel }} ({{ $modeKey }})</option>
        @endforeach
    </select>

    <select name="origin_location_id" class="rounded-lg border border-slate-300 px-3 py-2">
        <option value="">Semua Asal</option>
        @foreach($locations as $loc)
            <option value="{{ $loc->id }}" @selected((string)($filters['origin_location_id'] ?? '') === (string)$loc->id)>{{ $loc->code }} — {{ $loc->city }}</option>
        @endforeach
    </select>

    <select name="destination_location_id" class="rounded-lg border border-slate-300 px-3 py-2">
        <option value="">Semua Tujuan</option>
        @foreach($locations as $loc)
            <option value="{{ $loc->id }}" @selected((string)($filters['destination_location_id'] ?? '') === (string)$loc->id)>{{ $loc->code }} — {{ $loc->city }}</option>
        @endforeach
    </select>

    <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="rounded-lg border border-slate-300 px-3 py-2" title="Target tiba dari tanggal">
    <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="rounded-lg border border-slate-300 px-3 py-2" title="Target tiba sampai tanggal">

    <select name="is_delayed" class="rounded-lg border border-slate-300 px-3 py-2">
        <option value="">Semua Kondisi Jadwal</option>
        <option value="1" @selected(($filters['is_delayed'] ?? '') === '1')>Hanya yang Terlambat</option>
        <option value="0" @selected(($filters['is_delayed'] ?? '') === '0')>Hanya yang Tepat Waktu</option>
    </select>

    <select name="sort_by" class="rounded-lg border border-slate-300 px-3 py-2">
        <option value="created_at" @selected(($filters['sort_by'] ?? '') === 'created_at')>Urutkan: Tanggal Dibuat</option>
        <option value="expected_arrival_at" @selected(($filters['sort_by'] ?? '') === 'expected_arrival_at')>Urutkan: Target Tiba</option>
        <option value="delay_hours" @selected(($filters['sort_by'] ?? '') === 'delay_hours')>Urutkan: Jam Terlambat</option>
        <option value="shipment_number" @selected(($filters['sort_by'] ?? '') === 'shipment_number')>Urutkan: Nomor Resi</option>
    </select>

    <select name="sort_dir" class="rounded-lg border border-slate-300 px-3 py-2">
        <option value="desc" @selected(($filters['sort_dir'] ?? 'desc') === 'desc')>Terbaru / Terbesar</option>
        <option value="asc" @selected(($filters['sort_dir'] ?? '') === 'asc')>Terlama / Terkecil</option>
    </select>

    <div class="flex gap-2">
        <button type="submit" class="flex-1 rounded-lg bg-sky-600 text-white px-3 py-2 font-semibold hover:bg-sky-700">Cari</button>
        <a href="{{ route('shipments.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-slate-600 hover:bg-slate-100">Reset</a>
    </div>
</form>

<!-- Peta Pemantauan Pengiriman (Sesuai PPT: Leaflet + OpenStreetMap) -->
<div class="bg-white rounded-2xl border border-sky-200 overflow-hidden shadow-sm mb-5">
    <div class="px-5 py-3.5 bg-gradient-to-r from-sky-50 to-cyan-50 border-b border-sky-100 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-bold text-sky-900">Peta Lokasi &amp; Jalur Rute Pengiriman (Laut / Darat / Udara)</h2>
            <p class="text-xs text-slate-500">Klik pin atau tombol pengiriman untuk melihat jalur rute yang ditempuh (Laut, Udara, Darat, atau Multimodal).</p>
            <div class="flex flex-wrap items-center gap-2 mt-2 text-[11px] font-semibold">
                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-white border border-sky-200 text-sky-700">
                    <span class="w-4 border-t-2 border-dashed border-sky-600"></span> Laut (SEA)
                </span>
                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-white border border-indigo-200 text-indigo-700">
                    <span class="w-4 border-t-2 border-dotted border-indigo-600"></span> Udara (AIR)
                </span>
                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-white border border-emerald-200 text-emerald-700">
                    <span class="w-4 border-t-2 border-solid border-emerald-600"></span> Darat (LAND)
                </span>
                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-white border border-amber-200 text-amber-700">
                    <span class="w-4 border-t-2 border-dashed border-amber-600"></span> Multimodal
                </span>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-xs font-medium">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white border border-sky-200 text-sky-700">
                <span class="h-2.5 w-2.5 rounded-full bg-sky-500"></span> Tepat Waktu
            </span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white border border-amber-200 text-amber-700">
                <span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span> Terlambat
            </span>
            <button type="button" onclick="resetShipmentsMap()" class="px-3 py-1 rounded-full bg-white border border-sky-300 hover:bg-sky-100 text-sky-700 font-semibold transition">
                Reset Peta
            </button>
        </div>
    </div>
    <div id="selectedRouteBanner" class="hidden px-5 py-2.5 bg-slate-900 text-white text-xs flex flex-wrap items-center justify-between gap-2"></div>
    <div id="shipmentsMap" class="h-96 w-full cursor-grab active:cursor-grabbing"></div>
    <div id="shipmentsQuickList" class="px-4 py-2.5 bg-sky-50/70 border-t border-sky-100 flex flex-wrap gap-2 text-xs"></div>
</div>

<div class="bg-white rounded-2xl border border-sky-200 overflow-x-auto shadow-sm">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-sky-50/80 text-left text-xs font-semibold uppercase tracking-wider text-sky-900">
            <tr>
                <th class="px-4 py-3">No. Pengiriman</th>
                <th class="px-4 py-3">Rute</th>
                <th class="px-4 py-3">Ekspedisi</th>
                <th class="px-4 py-3">Pelanggan</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3">Target / ETA</th>
                <th class="px-4 py-3">Keterlambatan</th>
                <th class="px-4 py-3 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($shipments as $s)
                <tr class="hover:bg-sky-50/50">
                    <td class="px-4 py-3 font-semibold text-slate-900">
                        <a href="{{ route('shipments.show', $s) }}" class="text-sky-700 hover:underline">{{ $s->shipment_number }}</a>
                        <div class="text-xs font-normal text-slate-500">{{ $s->cargo_type }}</div>
                    </td>
                    <td class="px-4 py-3">
                        <div class="font-medium">{{ $s->originLocation->code }} &rarr; {{ $s->destinationLocation->code }}</div>
                        <div class="text-xs text-slate-500">{{ $s->originLocation->city }} ke {{ $s->destinationLocation->city }}</div>
                    </td>
                    <td class="px-4 py-3">
                        <div class="font-medium text-slate-900">{{ $s->carrier->name }}</div>
                        @php
                            $modeBadgeClass = match($s->carrier->mode) {
                                'AIR' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                'LAND' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'MULTIMODAL' => 'bg-amber-50 text-amber-700 border-amber-200',
                                default => 'bg-sky-50 text-sky-700 border-sky-200',
                            };
                        @endphp
                        <span class="inline-flex mt-0.5 px-2 py-0.5 rounded-full text-[10px] font-semibold border {{ $modeBadgeClass }}">
                            {{ $s->carrier->modeLabel() }} ({{ $s->carrier->mode }})
                        </span>
                    </td>
                    <td class="px-4 py-3 text-slate-700">{{ $s->customer->name }}</td>
                    <td class="px-4 py-3">
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-sky-100 text-sky-800">{{ $s->current_status }}</span>
                        @if($s->open_exceptions_count > 0)
                            <span class="ml-1 px-2 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-700">{{ $s->open_exceptions_count }} Kendala</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-xs text-slate-600">
                        <div>Target: {{ $s->expected_arrival_at->format('Y-m-d H:i') }}</div>
                        <div>ETA: {{ ($s->estimated_arrival_at ?? $s->expected_arrival_at)->format('Y-m-d H:i') }}</div>
                    </td>
                    <td class="px-4 py-3">
                        @if($s->is_delayed)
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                                +{{ $s->delay_hours }} jam ({{ $s->delay_severity }})
                            </span>
                        @else
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">Tepat Waktu</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                        <button type="button" onclick="focusShipmentPin({{ $s->id }})" class="px-2.5 py-1 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-700 text-xs font-semibold">Pantau di Peta</button>
                        <a href="{{ route('shipments.show', $s) }}" class="text-sky-700 hover:underline font-semibold text-xs">Detail Rute</a>
                        @if(auth()->user()->isStaff())
                            <a href="{{ route('shipments.edit', $s) }}" class="text-slate-600 hover:underline text-xs">Ubah</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="px-4 py-8 text-center text-slate-500">Tidak ada data pengiriman yang sesuai filter.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $shipments->links() }}
</div>

@push('scripts')
<script>
const listMapItems = @json($mapShipments);
const listMap = L.map('shipmentsMap', {
    center: [15, 70],
    zoom: 2,
    minZoom: 2,
    maxZoom: 18,
    dragging: true,
    scrollWheelZoom: true,
    doubleClickZoom: true,
    touchZoom: true,
    worldCopyJump: true
});

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 18,
    attribution: '&copy; OpenStreetMap contributors'
}).addTo(listMap);

function createListPinIcon(colorHex) {
    return L.divIcon({
        className: '',
        iconSize: [22, 32],
        iconAnchor: [11, 32],
        popupAnchor: [0, -28],
        html: `<svg width="22" height="32" viewBox="0 0 24 34" xmlns="http://www.w3.org/2000/svg"><path d="M12 0C5.37 0 0 5.37 0 12c0 8.5 12 22 12 22s12-13.5 12-22C24 5.37 18.63 0 12 0z" fill="${colorHex}" stroke="#ffffff" stroke-width="2"/><circle cx="12" cy="12" r="4.5" fill="#ffffff"/></svg>`
    });
}

const listLayer = L.layerGroup().addTo(listMap);
const selectedRouteLayer = L.layerGroup().addTo(listMap);
const listMarkers = {};
const quickContainer = document.getElementById('shipmentsQuickList');
const selectedRouteBanner = document.getElementById('selectedRouteBanner');

const ROUTE_MODE_STYLES = {
    SEA: { label: 'Jalur Laut (SEA)', short: 'Laut', color: '#0284c7', dashArray: '8, 6', badgeBg: '#0284c7' },
    AIR: { label: 'Jalur Udara (AIR)', short: 'Udara', color: '#6366f1', dashArray: '3, 6', badgeBg: '#4f46e5' },
    LAND: { label: 'Jalur Darat (LAND)', short: 'Darat', color: '#059669', dashArray: null, badgeBg: '#059669' },
    MULTIMODAL: { label: 'Jalur Multimodal (Gabungan)', short: 'Multimodal', color: '#d97706', dashArray: '10, 4, 2, 4', badgeBg: '#d97706' }
};

function getRouteStyle(mode) {
    return ROUTE_MODE_STYLES[mode] || ROUTE_MODE_STYLES.SEA;
}

function drawSelectedRoute(item) {
    selectedRouteLayer.clearLayers();
    if (!item || item.origin_lat === null || item.origin_lng === null || item.dest_lat === null || item.dest_lng === null) {
        return;
    }

    const modeStyle = getRouteStyle(item.carrier_mode);

    if (selectedRouteBanner) {
        selectedRouteBanner.classList.remove('hidden');
        selectedRouteBanner.innerHTML =
            `<div><span class="font-bold text-sky-300">${item.shipment_number}</span> &bull; Rute: <strong>${item.route}</strong> &bull; Ekspedisi: <strong>${item.carrier}</strong></div>` +
            `<div class="inline-flex items-center gap-2"><span class="px-2.5 py-0.5 rounded-full font-bold text-white" style="background:${modeStyle.badgeBg}">Rute Dipilih: ${modeStyle.label}</span></div>`;
    }

    L.marker([item.origin_lat, item.origin_lng], { icon: createListPinIcon('#10b981') })
        .addTo(selectedRouteLayer)
        .bindPopup(`<strong>Status:</strong> Asal (Origin)<br><strong>Lokasi:</strong> ${item.route.split(' -> ')[0]}<br><strong>Jalur:</strong> ${modeStyle.label}<br><strong>Pengiriman:</strong> ${item.shipment_number}`);

    L.marker([item.dest_lat, item.dest_lng], { icon: createListPinIcon('#1d4ed8') })
        .addTo(selectedRouteLayer)
        .bindPopup(`<strong>Status:</strong> Tujuan (${item.status})<br><strong>Lokasi:</strong> ${item.route.split(' -> ')[1] || ''}<br><strong>Jalur:</strong> ${modeStyle.label}<br><strong>Pengiriman:</strong> ${item.shipment_number}`);

    L.polyline([[item.origin_lat, item.origin_lng], [item.lat, item.lng], [item.dest_lat, item.dest_lng]], {
        color: modeStyle.color,
        weight: 3.5,
        opacity: 0.9,
        dashArray: modeStyle.dashArray
    }).addTo(selectedRouteLayer);

    const midLat = (item.origin_lat + item.dest_lat) / 2;
    const midLng = (item.origin_lng + item.dest_lng) / 2;
    L.marker([midLat, midLng], {
        icon: L.divIcon({
            className: '',
            iconSize: [120, 24],
            iconAnchor: [60, 12],
            html: `<div style="background:${modeStyle.badgeBg};color:#fff;font-size:11px;font-weight:700;padding:2px 8px;border-radius:9999px;border:2px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,0.25);white-space:nowrap;text-align:center;">${modeStyle.label}</div>`
        })
    }).addTo(selectedRouteLayer);
}

function renderListMap(items) {
    listLayer.clearLayers();
    if (quickContainer) quickContainer.innerHTML = '';

    // Simpan koordinat asli & konsisten dari database
    items.forEach(item => {
        const pinColor = item.is_delayed ? '#f59e0b' : '#0ea5e9';
        const modeStyle = getRouteStyle(item.carrier_mode);
        const marker = L.marker([item.lat, item.lng], { icon: createListPinIcon(pinColor) })
            .addTo(listLayer)
            .bindPopup(
                `<strong>${item.shipment_number}</strong><br>` +
                `<strong>Jalur Rute:</strong> ${modeStyle.label}<br>` +
                `<strong>Ekspedisi:</strong> ${item.carrier}<br>` +
                `<strong>Status:</strong> ${item.status}<br>` +
                `<strong>Lokasi:</strong> ${item.location}<br>` +
                `<strong>Waktu:</strong> ${item.time || '-'}<br>` +
                `<strong>Rute:</strong> ${item.route}<br>` +
                `<a href="${item.url}" style="color:#0284c7;font-weight:bold;">Lihat Detail &amp; Linimasa &rarr;</a>`
            );

        marker.on('click', () => {
            drawSelectedRoute(item);
        });

        listMarkers[item.id] = { marker, item, lat: item.lat, lng: item.lng };

        if (quickContainer) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-sky-200 hover:bg-sky-100 text-sky-800 font-medium transition';
            btn.innerHTML = `<span class="h-2 w-2 rounded-full ${item.is_delayed ? 'bg-amber-500' : 'bg-sky-500'}"></span><span>${item.shipment_number} (${item.route})</span><span class="px-1.5 py-0.5 rounded text-[10px] font-bold text-white" style="background:${modeStyle.badgeBg}">${modeStyle.short}</span>`;
            btn.onclick = () => focusShipmentPin(item.id);
            quickContainer.appendChild(btn);
        }
    });
}

renderListMap(listMapItems);

function focusShipmentPin(id) {
    const entry = listMarkers[id];
    if (!entry) return;
    drawSelectedRoute(entry.item);
    document.getElementById('shipmentsMap').scrollIntoView({ behavior: 'smooth', block: 'center' });
    listMap.setView([entry.lat, entry.lng], 4, { animate: true });
    entry.marker.openPopup();
}

function resetShipmentsMap() {
    selectedRouteLayer.clearLayers();
    if (selectedRouteBanner) {
        selectedRouteBanner.classList.add('hidden');
        selectedRouteBanner.innerHTML = '';
    }
    listMap.setView([15, 70], 2, { animate: true });
}
</script>
@endpush
@endsection
