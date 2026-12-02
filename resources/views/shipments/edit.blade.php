@extends('layouts.app')

@section('title', 'Ubah ' . $shipment->shipment_number)

@section('content')
<div class="max-w-4xl mx-auto">
    <div class="mb-5 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Ubah Pengiriman {{ $shipment->shipment_number }}</h1>
            <p class="text-sm text-slate-500">Status saat ini: {{ $shipment->current_status }}</p>
        </div>
        <a href="{{ route('shipments.show', $shipment) }}" class="text-sm text-slate-600 hover:underline">&larr; Kembali ke Detail Pengiriman</a>
    </div>

    <form method="POST" action="{{ route('shipments.update', $shipment) }}" class="bg-white rounded-xl border border-slate-200 p-6 space-y-5">
        @csrf
        @method('PUT')
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Pelanggan (Customer)</label>
                <select name="customer_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach($customers as $cust)
                        <option value="{{ $cust->id }}" @selected($shipment->customer_id == $cust->id)>{{ $cust->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Ekspedisi &amp; Jalur Rute</label>
                <select name="carrier_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach($carriers as $carrier)
                        <option value="{{ $carrier->id }}" @selected($shipment->carrier_id == $carrier->id)>{{ $carrier->name }} — {{ $carrier->modeLabel() }} ({{ $carrier->mode }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Lokasi Asal</label>
                <select name="origin_location_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" @selected($shipment->origin_location_id == $loc->id)>{{ $loc->code }} — {{ $loc->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Lokasi Tujuan</label>
                <select name="destination_location_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" @selected($shipment->destination_location_id == $loc->id)>{{ $loc->code }} — {{ $loc->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Jenis Barang / Kargo</label>
                <input name="cargo_type" type="text" value="{{ old('cargo_type', $shipment->cargo_type) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Status (Transisi Tervalidasi)</label>
                <select name="current_status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach($allowedNextStatuses as $st)
                        <option value="{{ $st }}" @selected($shipment->current_status === $st)>{{ $st }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Jadwal Keberangkatan</label>
                <input name="expected_departure_at" type="datetime-local" value="{{ optional($shipment->expected_departure_at)->format('Y-m-d\TH:i') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Target Tiba (Expected Arrival)</label>
                <input name="expected_arrival_at" type="datetime-local" value="{{ $shipment->expected_arrival_at->format('Y-m-d\TH:i') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Perkiraan Tiba Saat Ini (ETA)</label>
                <input name="estimated_arrival_at" type="datetime-local" value="{{ optional($shipment->estimated_arrival_at)->format('Y-m-d\TH:i') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Total Berat (kg)</label>
                    <input name="total_weight_kg" type="number" step="0.01" value="{{ old('total_weight_kg', $shipment->total_weight_kg) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Total Volume (CBM)</label>
                    <input name="total_volume_cbm" type="number" step="0.001" value="{{ old('total_volume_cbm', $shipment->total_volume_cbm) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Deskripsi / Catatan</label>
            <textarea name="description" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('description', $shipment->description) }}</textarea>
        </div>

        <div class="flex justify-between items-center pt-3 border-t border-slate-200">
            <button type="submit" class="px-5 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold">Simpan Perubahan</button>
        </div>
    </form>

    <form method="POST" action="{{ route('shipments.destroy', $shipment) }}" class="mt-4 text-right" onsubmit="return confirm('Hapus pengiriman ini (soft delete)?')">
        @csrf
        @method('DELETE')
        <button type="submit" class="px-4 py-2 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-sm font-medium">Hapus Pengiriman</button>
    </form>
</div>
@endsection
