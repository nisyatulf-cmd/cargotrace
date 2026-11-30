@extends('layouts.app')

@section('title', 'Pengaturan')

@section('content')
<div class="max-w-xl bg-white rounded-xl border border-slate-200 p-6">
    <h1 class="text-lg font-bold text-slate-900 mb-1">Pengaturan Skenario &amp; Batas Keterlambatan</h1>
    <p class="text-xs text-slate-500 mb-5">Atur batas toleransi keterlambatan ETA deterministik dan parameter skenario aktif.</p>

    <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-4 text-sm">
        @csrf
        <div>
            <label class="block font-medium text-slate-700 mb-1">Batas Keterlambatan / Delay Threshold (Jam)</label>
            <input name="delay_threshold_hours" type="number" step="0.5" min="0" max="168" value="{{ old('delay_threshold_hours', $delayThresholdHours) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <p class="text-xs text-slate-500 mt-1">Contoh parameter PPT: Kelompok A = 12 jam, Kelompok B = 18 jam, Kelompok C = 24 jam.</p>
        </div>
        <div>
            <label class="block font-medium text-slate-700 mb-1">Nama Skenario</label>
            <input name="scenario_name" type="text" value="{{ old('scenario_name', $scenarioName) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </div>
        <div>
            <label class="block font-medium text-slate-700 mb-1">KPI Utama</label>
            <input name="primary_kpi" type="text" value="{{ old('primary_kpi', $primaryKpi) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
        </div>
        <button type="submit" class="px-5 py-2 rounded-lg bg-slate-900 text-white font-semibold">Simpan Pengaturan</button>
    </form>
</div>
@endsection
