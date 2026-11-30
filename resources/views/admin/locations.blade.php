@extends('layouts.app')

@section('title', 'Lokasi')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 overflow-x-auto">
        <div class="px-5 py-4 border-b border-slate-200">
            <h1 class="text-lg font-bold text-slate-900">Lokasi Pelabuhan, Bandara &amp; Hub</h1>
        </div>
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3 text-left">Kode</th>
                    <th class="px-4 py-3 text-left">Ubah Lokasi &amp; Koordinat</th>
                    <th class="px-4 py-3 text-right">Hapus</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($locations as $loc)
                    <tr>
                        <td class="px-4 py-3 align-top">
                            <div class="font-semibold">{{ $loc->code }}</div>
                            <div class="text-xs text-slate-400">{{ $loc->origin_shipments_count + $loc->destination_shipments_count }} rute</div>
                        </td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('locations.update', $loc) }}" class="grid grid-cols-2 md:grid-cols-3 gap-1.5">
                                @csrf
                                @method('PUT')
                                <input name="name" type="text" value="{{ $loc->name }}" required class="col-span-2 md:col-span-1 rounded border border-slate-300 px-2 py-1 text-xs">
                                <input name="city" type="text" value="{{ $loc->city }}" required class="rounded border border-slate-300 px-2 py-1 text-xs">
                                <input name="country" type="text" value="{{ $loc->country }}" required class="rounded border border-slate-300 px-2 py-1 text-xs">
                                <select name="type" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                    @foreach($types as $t)
                                        <option value="{{ $t }}" @selected($loc->type === $t)>{{ $t }}</option>
                                    @endforeach
                                </select>
                                <input name="latitude" type="number" step="0.0000001" value="{{ $loc->latitude }}" required class="rounded border border-slate-300 px-2 py-1 text-xs">
                                <div class="flex gap-1">
                                    <input name="longitude" type="number" step="0.0000001" value="{{ $loc->longitude }}" required class="w-full rounded border border-slate-300 px-2 py-1 text-xs">
                                    <button type="submit" class="px-2.5 py-1 rounded bg-slate-900 text-white text-xs font-semibold">Simpan</button>
                                </div>
                            </form>
                        </td>
                        <td class="px-4 py-3 text-right align-top">
                            <form method="POST" action="{{ route('locations.destroy', $loc) }}" onsubmit="return confirm('Hapus lokasi {{ $loc->name }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1 rounded bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-medium">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="p-4">{{ $locations->links() }}</div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-5 h-fit space-y-4">
        <h2 class="text-sm font-semibold text-slate-800">Tambah Lokasi (dengan Pencarian Koordinat)</h2>
        <div class="flex gap-2">
            <input id="geocodeQuery" type="text" placeholder="Cari kota atau pelabuhan (Nominatim)" class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-xs">
            <button type="button" onclick="lookupGeocode()" class="px-3 py-2 rounded-lg bg-sky-600 text-white text-xs font-semibold">Cari Koordinat</button>
        </div>
        <p id="geocodeStatus" class="text-xs text-slate-500"></p>

        <form method="POST" action="{{ route('locations.store') }}" class="space-y-3 text-sm">
            @csrf
            <input name="code" type="text" required placeholder="Kode Lokasi (contoh: NLRTM)" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <input id="locName" name="name" type="text" required placeholder="Nama Pelabuhan / Hub" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <div class="grid grid-cols-2 gap-2">
                <input name="city" type="text" required placeholder="Kota" class="rounded-lg border border-slate-300 px-3 py-2">
                <input name="country" type="text" required placeholder="Negara" class="rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <select name="type" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                @foreach($types as $t)
                    <option value="{{ $t }}">{{ $t }}</option>
                @endforeach
            </select>
            <div class="grid grid-cols-2 gap-2">
                <input id="locLat" name="latitude" type="number" step="0.0000001" required placeholder="Latitude" class="rounded-lg border border-slate-300 px-3 py-2">
                <input id="locLng" name="longitude" type="number" step="0.0000001" required placeholder="Longitude" class="rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <button type="submit" class="w-full rounded-lg bg-slate-900 text-white font-semibold py-2">Simpan Lokasi</button>
        </form>
    </div>
</div>

@push('scripts')
<script>
async function lookupGeocode() {
    const q = document.getElementById('geocodeQuery').value.trim();
    const status = document.getElementById('geocodeStatus');
    if (!q) return;
    status.textContent = 'Mencari koordinat via OpenStreetMap Nominatim...';
    try {
        const res = await fetch(`{{ route('web-api.geocode') }}?q=${encodeURIComponent(q)}`);
        const json = await res.json();
        if (!res.ok || !json.success || !json.data?.length) {
            status.textContent = json.message || 'Koordinat tidak ditemukan.';
            return;
        }
        const first = json.data[0];
        document.getElementById('locLat').value = first.latitude;
        document.getElementById('locLng').value = first.longitude;
        if (!document.getElementById('locName').value) {
            document.getElementById('locName').value = first.display_name.split(',')[0];
        }
        status.textContent = `Ditemukan: ${first.display_name}`;
    } catch (e) {
        status.textContent = 'Layanan geocoding sedang tidak tersedia.';
    }
}
</script>
@endpush
@endsection
