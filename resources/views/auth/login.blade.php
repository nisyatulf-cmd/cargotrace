@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
<div class="min-h-[75vh] flex items-center justify-center">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-sm border border-slate-200 p-8">
        <div class="flex items-center gap-3 mb-6">
            <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-sky-500 text-slate-950 font-black text-lg">CT</span>
            <div>
                <h1 class="text-xl font-bold text-slate-900">CargoTrace</h1>
                <p class="text-xs text-slate-500">Platform Pelacakan Pengiriman Global</p>
            </div>
        </div>

        <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500">
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Kata Sandi</label>
                <input id="password" name="password" type="password" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500">
            </div>

            <div class="flex items-center justify-between text-sm">
                <label class="inline-flex items-center gap-2 text-slate-600">
                    <input type="checkbox" name="remember" class="rounded border-slate-300">
                    Ingat saya
                </label>
                <a href="{{ route('register') }}" class="text-sky-600 hover:underline font-medium">Daftar akun pelanggan</a>
            </div>

            <button type="submit" class="w-full rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-semibold py-2.5 text-sm transition">
                Masuk
            </button>
        </form>

        <div class="mt-6 pt-5 border-t border-slate-200">
            <p class="text-xs font-semibold tracking-wider text-slate-500 uppercase mb-2">Pilih Akun</p>
            <div class="grid grid-cols-1 gap-2 text-xs">
                <button type="button" onclick="selectAccountEmail('admin@cargotrace.test')" class="text-left px-3 py-2 rounded-lg bg-slate-50 hover:bg-sky-50 border border-slate-200 transition">
                    <span class="font-semibold text-slate-800">Admin:</span> admin@cargotrace.test
                </button>
                <button type="button" onclick="selectAccountEmail('operator@cargotrace.test')" class="text-left px-3 py-2 rounded-lg bg-slate-50 hover:bg-sky-50 border border-slate-200 transition">
                    <span class="font-semibold text-slate-800">Operator:</span> operator@cargotrace.test
                </button>
                <button type="button" onclick="selectAccountEmail('customer1@cargotrace.test')" class="text-left px-3 py-2 rounded-lg bg-slate-50 hover:bg-sky-50 border border-slate-200 transition">
                    <span class="font-semibold text-slate-800">Pelanggan (Customer):</span> customer1@cargotrace.test
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function selectAccountEmail(email) {
    document.getElementById('email').value = email;
    const passwordInput = document.getElementById('password');
    passwordInput.value = '';
    passwordInput.focus();
}
</script>
@endpush
@endsection
