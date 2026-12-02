@extends('layouts.app')

@section('title', $shipment->shipment_number)

@section('content')
<div class="flex flex-wrap items-start justify-between gap-4 mb-6">
    <div>
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-bold text-slate-900">{{ $shipment->shipment_number }}</h1>
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-sky-100 text-sky-800">{{ $shipment->current_status }}</span>
            @php
                $routeBadgeClass = match($shipment->carrier->mode) {
                    'AIR' => 'bg-indigo-100 text-indigo-800',
                    'LAND' => 'bg-emerald-100 text-emerald-800',
                    'MULTIMODAL' => 'bg-amber-100 text-amber-800',
                    default => 'bg-cyan-100 text-cyan-800',
                };
            @endphp
            <span class="px-3 py-1 rounded-full text-xs font-bold {{ $routeBadgeClass }}">
                {{ $shipment->carrier->modeLabel() }} ({{ $shipment->carrier->mode }})
            </span>
            @if($shipment->is_delayed)
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800">TERLAMBAT &bull; {{ $shipment->delay_severity }} (+{{ $shipment->delay_hours }} jam)</span>
            @else
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">TEPAT WAKTU</span>
            @endif
        </div>
        <p class="text-sm text-slate-500 mt-1">
            {{ $shipment->originLocation->name }} ({{ $shipment->originLocation->code }})
            &rarr;
            {{ $shipment->destinationLocation->name }} ({{ $shipment->destinationLocation->code }})
            &bull; Ekspedisi: <strong>{{ $shipment->carrier->name }}</strong> ({{ $shipment->carrier->modeLabel() }})
            &bull; Pelanggan: <strong>{{ $shipment->customer->name }}</strong>
        </p>
    </div>

    <div class="flex gap-2">
        <a href="{{ route('shipments.index') }}" class="px-3 py-2 rounded-lg border border-slate-300 text-sm text-slate-700 hover:bg-slate-100">&larr; Semua Pengiriman</a>
        @if(auth()->user()->isStaff())
            <a href="{{ route('shipments.edit', $shipment) }}" class="px-4 py-2 rounded-lg bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800">Ubah Pengiriman</a>
        @endif
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-sm font-semibold text-slate-800">Peta Rute &amp; Titik Pelacakan (Leaflet + OpenStreetMap)</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $routeBadgeClass }}">
                        Rute Diambil: {{ $shipment->carrier->modeLabel() }} ({{ $shipment->carrier->mode }})
                    </span>
                </div>
                <div class="flex flex-wrap items-center gap-3 text-[11px] text-slate-500 mt-1.5">
                    <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span> Asal (Origin)</span>
                    <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full bg-sky-500"></span> Titik Perjalanan</span>
                    <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full bg-rose-500"></span> Kendala</span>
                    <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full bg-blue-700"></span> Tujuan (Destination)</span>
                    <span class="text-slate-300">|</span>
                    <span class="inline-flex items-center gap-1 text-sky-700 font-medium"><span class="w-3.5 border-t-2 border-dashed border-sky-600"></span> Laut</span>
                    <span class="inline-flex items-center gap-1 text-indigo-700 font-medium"><span class="w-3.5 border-t-2 border-dotted border-indigo-600"></span> Udara</span>
                    <span class="inline-flex items-center gap-1 text-emerald-700 font-medium"><span class="w-3.5 border-t-2 border-solid border-emerald-600"></span> Darat</span>
                    <span class="inline-flex items-center gap-1 text-amber-700 font-medium"><span class="w-3.5 border-t-2 border-dashed border-amber-600"></span> Multimodal</span>
                </div>
            </div>
            <div class="flex items-center gap-3 text-xs text-slate-500">
                <span>Posisi Terkini: <span id="liveCurrentLocation" class="font-medium text-slate-700">{{ $shipment->current_location_name ?? 'Asal' }}</span></span>
                <button type="button" onclick="centerDetailMap()" class="text-sky-600 hover:underline font-semibold">Pusatkan</button>
                <button type="button" onclick="refreshLiveRoute()" class="text-sky-600 hover:underline font-semibold">Perbarui</button>
            </div>
        </div>
        <div id="shipmentMap" class="h-80 w-full cursor-grab active:cursor-grabbing"></div>
    </div>

    <div class="space-y-4">
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="text-sm font-semibold text-slate-800 mb-3">Aturan ETA &amp; Keterlambatan Deterministik</h2>
            <dl class="space-y-2 text-xs">
                <div class="flex justify-between"><dt class="text-slate-500">Target Tiba</dt><dd class="font-medium">{{ $shipment->expected_arrival_at->format('Y-m-d H:i') }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Perkiraan Tiba (ETA)</dt><dd class="font-medium">{{ optional($shipment->estimated_arrival_at)->format('Y-m-d H:i') ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Tiba Aktual</dt><dd class="font-medium">{{ optional($shipment->actual_arrival_at)->format('Y-m-d H:i') ?? 'Belum Tiba' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Melewati Batas Toleransi?</dt><dd class="font-semibold {{ $shipment->exceeds_delay_threshold ? 'text-rose-700' : 'text-emerald-700' }}">{{ $shipment->exceeds_delay_threshold ? 'YA' : 'TIDAK' }}</dd></div>
            </dl>
            <div class="mt-3 rounded-lg bg-slate-50 border border-slate-200 p-3 text-xs text-slate-700">
                {{ $shipment->delay_reason }}
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <div class="flex items-center justify-between mb-2">
                <h2 class="text-sm font-semibold text-slate-800">Cuaca Lokasi Saat Ini / Tujuan</h2>
                <button type="button" onclick="refreshWeather()" class="text-xs text-sky-600 hover:underline">Muat Ulang</button>
            </div>
            <div id="weatherBox" class="text-xs text-slate-600 space-y-1">
                <p class="text-slate-400">Memuat data cuaca terkini...</p>
            </div>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5">
        <h2 class="text-sm font-semibold text-slate-800 mb-4">Linimasa Riwayat Pelacakan (Kronologis)</h2>
        <ol class="relative border-l border-slate-200 ml-3 space-y-5">
            @forelse($shipment->trackingEvents as $ev)
                <li class="ml-6">
                    <span class="absolute -left-2.5 flex h-5 w-5 items-center justify-center rounded-full {{ $ev->is_exception ? 'bg-rose-500' : 'bg-sky-600' }} text-white text-[10px] font-bold">
                        {{ $ev->is_exception ? '!' : '•' }}
                    </span>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-bold px-2 py-0.5 rounded {{ $ev->is_exception ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-800' }}">
                            {{ $ev->event_type }}
                        </span>
                        <span class="text-xs font-medium text-slate-700">{{ $ev->location_name }}</span>
                        <span class="text-xs text-slate-400">{{ $ev->occurred_at->format('Y-m-d H:i') }}</span>
                    </div>
                    <p class="text-sm text-slate-700 mt-1">{{ $ev->description }}</p>
                    <p class="text-xs text-slate-400 mt-0.5">Dicatat oleh {{ $ev->creator->name ?? 'Sistem' }}</p>
                </li>
            @empty
                <li class="ml-6 text-sm text-slate-500">Belum ada riwayat pelacakan yang tercatat.</li>
            @endforelse
        </ol>
    </div>

    @if(auth()->user()->isStaff())
    <div class="bg-white rounded-xl border border-slate-200 p-5 h-fit">
        <h2 class="text-sm font-semibold text-slate-800 mb-3">Tambah Riwayat Pelacakan</h2>
        @if(empty($allowedNextStatuses))
            <p class="text-xs text-slate-500 bg-slate-50 p-3 rounded-lg">
                Pengiriman ini sudah berada pada status akhir <strong>{{ $shipment->current_status }}</strong>. Perubahan status lanjutan tidak diizinkan.
            </p>
        @else
            <form method="POST" action="{{ route('shipments.tracking.store', $shipment) }}" class="space-y-3 text-sm">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Status Berikutnya *</label>
                    <select name="event_type" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach($allowedNextStatuses as $st)
                            <option value="{{ $st }}">{{ $st }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Lokasi Pelabuhan / Hub</label>
                    <select name="location_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">— Lokasi Kustom —</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}">{{ $loc->code }} — {{ $loc->name }} ({{ $loc->city }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Nama Lokasi (jika kustom)</label>
                    <input name="location_name" type="text" placeholder="Contoh: Titik Pantau Selat Malaka" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Latitude (opsional)</label>
                        <input name="latitude" type="number" step="0.0000001" placeholder="1.2644" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Longitude (opsional)</label>
                        <input name="longitude" type="number" step="0.0000001" placeholder="103.8220" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Perbarui ETA (opsional)</label>
                    <input name="estimated_arrival_at" type="datetime-local" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Keterangan *</label>
                    <textarea name="description" rows="2" required placeholder="Kapal berangkat / lolos pemeriksaan bea cukai..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
                <button type="submit" class="w-full rounded-lg bg-sky-600 hover:bg-sky-700 text-white font-semibold py-2 text-sm">Catat Riwayat</button>
            </form>
        @endif
    </div>
    @endif
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5">
        <h2 class="text-sm font-semibold text-slate-800 mb-3">Daftar Kendala &amp; Rincian Barang</h2>

        <div class="space-y-3 mb-6">
            @forelse($shipment->exceptions as $ex)
                <div class="rounded-lg border border-slate-200 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="font-semibold text-sm text-slate-900">{{ $ex->title }}</span>
                            <span class="ml-2 text-xs px-2 py-0.5 rounded bg-slate-100 text-slate-700">{{ $ex->exception_type }}</span>
                            <span class="ml-1 text-xs px-2 py-0.5 rounded bg-amber-100 text-amber-800">{{ $ex->severity }}</span>
                        </div>
                        <span class="text-xs font-bold px-2.5 py-0.5 rounded-full {{ $ex->status === 'RESOLVED' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">{{ $ex->status }}</span>
                    </div>
                    <p class="text-xs text-slate-600 mt-1">{{ $ex->description }}</p>
                    <p class="text-[11px] text-slate-400 mt-1">
                        Terdeteksi: {{ $ex->detected_at->format('Y-m-d H:i') }}
                        @if($ex->resolved_at)
                            &bull; Selesai: {{ $ex->resolved_at->format('Y-m-d H:i') }} ({{ $ex->resolution_notes }})
                        @endif
                    </p>
                    @if(auth()->user()->isStaff() && $ex->status !== 'RESOLVED')
                        <form method="POST" action="{{ route('exceptions.update', $ex) }}" class="mt-3 flex flex-wrap gap-2 items-center">
                            @csrf
                            @method('PATCH')
                            <select name="status" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                @if($ex->status === 'OPEN')
                                    <option value="INVESTIGATING">INVESTIGATING</option>
                                @endif
                                <option value="RESOLVED">RESOLVED</option>
                            </select>
                            <input type="text" name="resolution_notes" placeholder="Catatan penyelesaian" class="flex-1 rounded border border-slate-300 px-2 py-1 text-xs">
                            <button type="submit" class="px-3 py-1 rounded bg-slate-900 text-white text-xs font-semibold">Perbarui</button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="text-sm text-slate-500">Belum ada kendala yang dilaporkan untuk pengiriman ini.</p>
            @endforelse
        </div>

        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Rincian Barang ({{ $shipment->total_weight_kg }} kg &bull; {{ $shipment->total_volume_cbm }} CBM)</h3>
        <table class="min-w-full text-xs border border-slate-200 rounded-lg overflow-hidden">
            <thead class="bg-slate-50 text-slate-500">
                <tr>
                    <th class="px-3 py-2 text-left">SKU</th>
                    <th class="px-3 py-2 text-left">Nama Barang</th>
                    <th class="px-3 py-2 text-right">Jumlah</th>
                    <th class="px-3 py-2 text-right">Berat Satuan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($shipment->items as $item)
                    <tr>
                        <td class="px-3 py-2">{{ $item->sku ?? '—' }}</td>
                        <td class="px-3 py-2 font-medium">{{ $item->name }}</td>
                        <td class="px-3 py-2 text-right">{{ $item->quantity }}</td>
                        <td class="px-3 py-2 text-right">{{ $item->unit_weight_kg }} kg</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-3 py-3 text-slate-500">Belum ada rincian item barang yang dicatat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if(auth()->user()->isStaff())
    <div class="bg-white rounded-xl border border-slate-200 p-5 h-fit">
        <h2 class="text-sm font-semibold text-slate-800 mb-3">Laporkan Kendala</h2>
        <form method="POST" action="{{ route('shipments.exceptions.store', $shipment) }}" class="space-y-3 text-sm">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Jenis Kendala *</label>
                <select name="exception_type" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach($exceptionTypes as $t)
                        <option value="{{ $t }}">{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Tingkat Keparahan *</label>
                <select name="severity" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach($exceptionSeverities as $sev)
                        <option value="{{ $sev }}" @selected($sev === 'HIGH')>{{ $sev }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Judul Kendala *</label>
                <input name="title" type="text" required placeholder="Contoh: Pemeriksaan bea cukai" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Deskripsi *</label>
                <textarea name="description" rows="2" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Revisi ETA (opsional)</label>
                <input name="estimated_arrival_at" type="datetime-local" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button type="submit" class="w-full rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-semibold py-2 text-sm">Laporkan Kendala</button>
        </form>
    </div>
    @endif
</div>

@push('scripts')
@php
    $originMapLabel = $shipment->originLocation->name . ' (' . $shipment->originLocation->code . ')';
    $destMapLabel = $shipment->destinationLocation->name . ' (' . $shipment->destinationLocation->code . ')';
    $mapEvents = $shipment->trackingEvents
        ->filter(fn ($e) => $e->latitude !== null && $e->longitude !== null)
        ->values()
        ->map(fn ($e) => [
            'status' => $e->event_type,
            'location' => $e->location_name,
            'time' => $e->occurred_at->format('Y-m-d H:i'),
            'lat' => $e->latitude,
            'lng' => $e->longitude,
            'is_exception' => $e->is_exception,
        ])
        ->all();
@endphp
<script>
const origin = {
    name: @json($originMapLabel),
    time: @json(optional($shipment->actual_departure_at ?? $shipment->expected_departure_at ?? $shipment->created_at)->format('Y-m-d H:i')),
    lat: {{ $shipment->originLocation->latitude }},
    lng: {{ $shipment->originLocation->longitude }}
};
const dest = {
    name: @json($destMapLabel),
    time: @json(optional($shipment->actual_arrival_at ?? $shipment->estimated_arrival_at ?? $shipment->expected_arrival_at)->format('Y-m-d H:i')),
    lat: {{ $shipment->destinationLocation->latitude }},
    lng: {{ $shipment->destinationLocation->longitude }}
};
const events = @json($mapEvents);

function createPinIcon(colorHex) {
    return L.divIcon({
        className: '',
        iconSize: [24, 34],
        iconAnchor: [12, 34],
        popupAnchor: [0, -30],
        html: `<svg width="24" height="34" viewBox="0 0 24 34" xmlns="http://www.w3.org/2000/svg"><path d="M12 0C5.37 0 0 5.37 0 12c0 8.5 12 22 12 22s12-13.5 12-22C24 5.37 18.63 0 12 0z" fill="${colorHex}" stroke="#ffffff" stroke-width="2"/><circle cx="12" cy="12" r="4.5" fill="#ffffff"/></svg>`
    });
}

const map = L.map('shipmentMap', {
    center: [(origin.lat + dest.lat) / 2, (origin.lng + dest.lng) / 2],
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
}).addTo(map);

const routeLayer = L.layerGroup().addTo(map);
const initialCarrierMode = @json($shipment->carrier->mode);
const carrierName = @json($shipment->carrier->name);

const ROUTE_MODE_STYLES = {
    SEA: { label: 'Jalur Laut (SEA)', color: '#0284c7', dashArray: '8, 6', badgeBg: '#0284c7' },
    AIR: { label: 'Jalur Udara (AIR)', color: '#6366f1', dashArray: '3, 6', badgeBg: '#4f46e5' },
    LAND: { label: 'Jalur Darat (LAND)', color: '#059669', dashArray: null, badgeBg: '#059669' },
    MULTIMODAL: { label: 'Jalur Multimodal', color: '#d97706', dashArray: '10, 4, 2, 4', badgeBg: '#d97706' }
};

function renderShipmentRoute(eventList, currentLat, currentLng, currentLocName, currentStatus, carrierMode = initialCarrierMode) {
    routeLayer.clearLayers();
    const points = [];
    const modeStyle = ROUTE_MODE_STYLES[carrierMode] || ROUTE_MODE_STYLES.SEA;

    L.marker([origin.lat, origin.lng], { icon: createPinIcon('#10b981') })
        .addTo(routeLayer)
        .bindPopup(`<strong>Status:</strong> Asal (Origin)<br><strong>Jalur Rute:</strong> ${modeStyle.label}<br><strong>Lokasi:</strong> ${origin.name}<br><strong>Waktu:</strong> ${origin.time}`);
    points.push([origin.lat, origin.lng]);

    eventList.forEach(ev => {
        points.push([ev.lat, ev.lng]);
        L.marker([ev.lat, ev.lng], { icon: createPinIcon(ev.is_exception ? '#e11d48' : '#0ea5e9') })
            .addTo(routeLayer)
            .bindPopup(`<strong>Status:</strong> ${ev.status}${ev.is_exception ? ' (Exception)' : ''}<br><strong>Jalur Rute:</strong> ${modeStyle.label}<br><strong>Lokasi:</strong> ${ev.location}<br><strong>Waktu:</strong> ${ev.time}`);
    });

    L.marker([dest.lat, dest.lng], { icon: createPinIcon('#1d4ed8') })
        .addTo(routeLayer)
        .bindPopup(`<strong>Status:</strong> Tujuan (${currentStatus})<br><strong>Jalur Rute:</strong> ${modeStyle.label}<br><strong>Lokasi:</strong> ${dest.name}<br><strong>Waktu Target/ETA:</strong> ${dest.time}`);
    points.push([dest.lat, dest.lng]);

    if (points.length >= 2) {
        L.polyline(points, { color: modeStyle.color, weight: 3.5, opacity: 0.9, dashArray: modeStyle.dashArray }).addTo(routeLayer);

        const midIdx = Math.floor(points.length / 2);
        const pA = points[Math.max(0, midIdx - 1)];
        const pB = points[midIdx];
        const midLat = (pA[0] + pB[0]) / 2;
        const midLng = (pA[1] + pB[1]) / 2;
        L.marker([midLat, midLng], {
            icon: L.divIcon({
                className: '',
                iconSize: [140, 24],
                iconAnchor: [70, 12],
                html: `<div style="background:${modeStyle.badgeBg};color:#fff;font-size:11px;font-weight:700;padding:2px 8px;border-radius:9999px;border:2px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,0.25);white-space:nowrap;text-align:center;">${modeStyle.label}</div>`
            })
        })
            .addTo(routeLayer)
            .bindPopup(`<strong>Jalur Rute:</strong> ${modeStyle.label}<br><strong>Ekspedisi:</strong> ${carrierName}`);
    }
}

function centerDetailMap() {
    map.setView([(origin.lat + dest.lat) / 2, (origin.lng + dest.lng) / 2], 2, { animate: true });
}

renderShipmentRoute(
    events,
    {{ $shipment->current_latitude ?? 'null' }},
    {{ $shipment->current_longitude ?? 'null' }},
    @json($shipment->current_location_name ?? 'Asal'),
    @json($shipment->current_status),
    initialCarrierMode
);

async function refreshLiveRoute() {
    try {
        const res = await fetch('{{ route('web-api.shipments.live', $shipment) }}', { headers: { 'Accept': 'application/json' } });
        if (!res.ok) return;
        const json = await res.json();
        if (json.success && Array.isArray(json.events)) {
            renderShipmentRoute(json.events, json.current_latitude, json.current_longitude, json.current_location_name, json.current_status, json.carrier_mode || initialCarrierMode);
            const locEl = document.getElementById('liveCurrentLocation');
            if (locEl && json.current_location_name) locEl.textContent = json.current_location_name;
        }
    } catch (e) {
        // Abaikan gangguan jaringan sementara
    }
}

async function refreshWeather() {
    const box = document.getElementById('weatherBox');
    box.innerHTML = '<p class="text-slate-400">Memuat data cuaca...</p>';
    try {
        const lat = {{ $shipment->current_latitude ?? $shipment->destinationLocation->latitude }};
        const lon = {{ $shipment->current_longitude ?? $shipment->destinationLocation->longitude }};
        const res = await fetch(`{{ route('web-api.weather') }}?lat=${lat}&lon=${lon}`);
        const json = await res.json();
        if (!res.ok || !json.success) {
            box.innerHTML = `<p class="text-amber-700">Cuaca tidak tersedia: ${json.message || 'Layanan bermasalah'}</p>`;
            return;
        }
        const d = json.data;
        box.innerHTML = `
            <p><strong>Kondisi:</strong> ${d.condition}</p>
            <p><strong>Suhu:</strong> ${d.temperature_c} &deg;C &bull; <strong>Angin:</strong> ${d.wind_speed_kmh} km/jam</p>
            <p class="text-[11px] text-slate-400">Sumber: ${json.source}. Data cuaca bersifat informasi kondisi saat ini, bukan prediksi AI keterlambatan.</p>
        `;
    } catch (e) {
        box.innerHTML = '<p class="text-amber-700">Gagal memuat cuaca karena gangguan jaringan.</p>';
    }
}

document.addEventListener('DOMContentLoaded', () => {
    refreshWeather();
});
</script>
@endpush
@endsection
