@extends('layouts.app')

@section('title', 'Buat Pengiriman Baru')

@section('content')
<div class="max-w-4xl mx-auto">
    <div class="mb-5 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Buat Pengiriman Baru</h1>
            <p class="text-sm text-slate-500">Daftarkan pengiriman baru beserta aturan ETA deterministik dan detail barang.</p>
        </div>
        <a href="{{ route('shipments.index') }}" class="text-sm text-slate-600 hover:underline">&larr; Kembali ke Daftar Pengiriman</a>
    </div>

    <form method="POST" action="{{ route('shipments.store') }}" class="bg-white rounded-xl border border-slate-200 p-6 space-y-5">
        @csrf
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nomor Resi / Pengiriman (opsional, otomatis jika kosong)</label>
                <input name="shipment_number" type="text" value="{{ old('shipment_number') }}" placeholder="Contoh: CT-2026-0101" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Pelanggan *</label>
                <select name="customer_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach($customers as $cust)
                        <option value="{{ $cust->id }}" @selected(old('customer_id') == $cust->id)>{{ $cust->name }} ({{ $cust->email }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Ekspedisi &amp; Jalur Rute *</label>
                <select name="carrier_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach($carriers as $carrier)
                        <option value="{{ $carrier->id }}" @selected(old('carrier_id') == $carrier->id)>{{ $carrier->name }} — {{ $carrier->modeLabel() }} ({{ $carrier->mode }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Jenis Barang / Kargo *</label>
                <input name="cargo_type" type="text" value="{{ old('cargo_type', 'Elektronik Kontainer') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Lokasi Asal *</label>
                <select name="origin_location_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" @selected(old('origin_location_id') == $loc->id)>{{ $loc->code }} — {{ $loc->name }} ({{ $loc->country }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Lokasi Tujuan *</label>
                <select name="destination_location_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" @selected(old('destination_location_id') == $loc->id)>{{ $loc->code }} — {{ $loc->name }} ({{ $loc->country }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Jadwal Keberangkatan</label>
                <input name="expected_departure_at" type="datetime-local" value="{{ old('expected_departure_at') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Target Tiba *</label>
                <input name="expected_arrival_at" type="datetime-local" value="{{ old('expected_arrival_at', now()->addDays(7)->format('Y-m-d\TH:i')) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Perkiraan Tiba Saat Ini (ETA)</label>
                <input name="estimated_arrival_at" type="datetime-local" value="{{ old('estimated_arrival_at') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Total Berat (kg)</label>
                    <input name="total_weight_kg" type="number" step="0.01" value="{{ old('total_weight_kg', 0) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Total Volume (CBM)</label>
                    <input name="total_volume_cbm" type="number" step="0.001" value="{{ old('total_volume_cbm', 0) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Deskripsi / Catatan</label>
            <textarea name="description" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('description') }}</textarea>
        </div>

        <div class="border-t border-slate-200 pt-4">
            <div class="flex items-center justify-between mb-2">
                <h2 class="text-sm font-semibold text-slate-800">Rincian Barang (Opsional)</h2>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-3 text-sm">
                <input name="items[0][sku]" type="text" placeholder="Kode SKU" class="rounded-lg border border-slate-300 px-3 py-2">
                <input name="items[0][name]" type="text" placeholder="Nama Barang" class="rounded-lg border border-slate-300 px-3 py-2">
                <input name="items[0][quantity]" type="number" min="1" value="1" placeholder="Jumlah" class="rounded-lg border border-slate-300 px-3 py-2">
                <input name="items[0][unit_weight_kg]" type="number" step="0.01" placeholder="Berat Satuan (kg)" class="rounded-lg border border-slate-300 px-3 py-2">
            </div>
        </div>

        <div class="flex justify-end gap-3 pt-2">
            <a href="{{ route('shipments.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 text-sm text-slate-700">Batal</a>
            <button type="submit" class="px-5 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold">Simpan Pengiriman</button>
        </div>
    </form>
</div>
@endsection
