@extends('layouts.app')

@section('title', 'Ekspedisi')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 overflow-x-auto">
        <div class="px-5 py-4 border-b border-slate-200">
            <h1 class="text-lg font-bold text-slate-900">Daftar Ekspedisi</h1>
        </div>
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3 text-left">Kode &amp; Pengiriman</th>
                    <th class="px-4 py-3 text-left">Ubah Detail &amp; Status</th>
                    <th class="px-4 py-3 text-right">Hapus</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($carriers as $c)
                    <tr>
                        <td class="px-4 py-3 align-top">
                            <div class="font-semibold">{{ $c->code }}</div>
                            <div class="text-xs text-slate-500">{{ $c->shipments_count }} pengiriman</div>
                        </td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('carriers.update', $c) }}" class="flex flex-wrap items-center gap-2">
                                @csrf
                                @method('PUT')
                                <input name="name" type="text" value="{{ $c->name }}" required class="rounded border border-slate-300 px-2 py-1 text-xs w-40">
                                <select name="mode" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                    @foreach($modes as $mode)
                                        <option value="{{ $mode }}" @selected($c->mode === $mode)>{{ $mode }}</option>
                                    @endforeach
                                </select>
                                <input name="contact_email" type="email" value="{{ $c->contact_email }}" placeholder="Email" class="rounded border border-slate-300 px-2 py-1 text-xs w-36">
                                <select name="is_active" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                    <option value="1" @selected($c->is_active)>Aktif</option>
                                    <option value="0" @selected(! $c->is_active)>Nonaktif</option>
                                </select>
                                <button type="submit" class="px-2.5 py-1 rounded bg-slate-900 text-white text-xs font-semibold">Simpan</button>
                            </form>
                        </td>
                        <td class="px-4 py-3 text-right align-top">
                            <form method="POST" action="{{ route('carriers.destroy', $c) }}" onsubmit="return confirm('Hapus ekspedisi {{ $c->name }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1 rounded bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-medium">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="p-4">{{ $carriers->links() }}</div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-5 h-fit">
        <h2 class="text-sm font-semibold text-slate-800 mb-3">Tambah Ekspedisi Baru</h2>
        <form method="POST" action="{{ route('carriers.store') }}" class="space-y-3 text-sm">
            @csrf
            <input name="code" type="text" required placeholder="Kode Ekspedisi (contoh: MAEU)" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <input name="name" type="text" required placeholder="Nama Ekspedisi" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <select name="mode" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                @foreach($modes as $mode)
                    <option value="{{ $mode }}">{{ $mode }}</option>
                @endforeach
            </select>
            <input name="contact_email" type="email" placeholder="Email Kontak" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <input name="contact_phone" type="text" placeholder="No. Telepon Kontak" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <button type="submit" class="w-full rounded-lg bg-slate-900 text-white font-semibold py-2">Simpan Ekspedisi</button>
        </form>
    </div>
</div>
@endsection
