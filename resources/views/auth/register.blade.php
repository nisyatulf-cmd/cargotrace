@extends('layouts.app')

@section('title', 'Daftar Akun Pelanggan')

@section('content')
<div class="min-h-[75vh] flex items-center justify-center">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-sm border border-slate-200 p-8">
        <h1 class="text-xl font-bold text-slate-900 mb-1">Buat Akun Pelanggan</h1>
        <p class="text-xs text-slate-500 mb-6">Pantau status pengiriman, linimasa perjalanan, dan peringatan keterlambatan Anda.</p>

        <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Lengkap</label>
                <input name="name" type="text" value="{{ old('name') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                <input name="email" type="email" value="{{ old('email') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Perusahaan</label>
                    <input name="company_name" type="text" value="{{ old('company_name') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">No. Telepon</label>
                    <input name="phone" type="text" value="{{ old('phone') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Kata Sandi</label>
                <input name="password" type="password" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Konfirmasi Kata Sandi</label>
                <input name="password_confirmation" type="password" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button type="submit" class="w-full rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-semibold py-2.5 text-sm">Daftar Sekarang</button>
        </form>

        <p class="mt-4 text-center text-sm text-slate-600">
            Sudah punya akun? <a href="{{ route('login') }}" class="text-sky-600 hover:underline font-medium">Masuk di sini</a>
        </p>
    </div>
</div>
@endsection
