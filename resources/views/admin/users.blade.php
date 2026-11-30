@extends('layouts.app')

@section('title', 'Pengguna')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 overflow-x-auto">
        <div class="px-5 py-4 border-b border-slate-200">
            <h1 class="text-lg font-bold text-slate-900">Manajemen Pengguna &amp; Peran</h1>
            <p class="text-xs text-slate-500">Kelola peran (Admin, Operator, Customer), aktivasi akun, dan reset kata sandi.</p>
        </div>
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3 text-left">Pengguna</th>
                    <th class="px-4 py-3 text-left">Peran, Status &amp; Pengaturan Cepat</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($users as $u)
                    <tr>
                        <td class="px-4 py-3 align-top">
                            <div class="font-semibold text-slate-900">{{ $u->name }}</div>
                            <div class="text-xs text-slate-500">{{ $u->email }}</div>
                            <div class="text-xs text-slate-400">{{ $u->company_name ?? '—' }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('admin.users.update', $u) }}" class="flex flex-wrap items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <input type="text" name="name" value="{{ $u->name }}" class="rounded border border-slate-300 px-2 py-1 text-xs w-44" title="Nama lengkap">
                                <select name="role" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                    @foreach($roles as $role)
                                        <option value="{{ $role }}" @selected($u->role === $role)>{{ strtoupper($role) }}</option>
                                    @endforeach
                                </select>
                                <select name="is_active" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                    <option value="1" @selected($u->is_active)>Aktif</option>
                                    <option value="0" @selected(! $u->is_active)>Nonaktif</option>
                                </select>
                                <input type="password" name="new_password" placeholder="Kata sandi baru (opsional)" class="rounded border border-slate-300 px-2 py-1 text-xs w-40">
                                <button type="submit" class="px-3 py-1 rounded bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold">Simpan</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="p-4">{{ $users->links() }}</div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-5 h-fit">
        <h2 class="text-sm font-semibold text-slate-800 mb-3">Tambah Pengguna Baru</h2>
        <form method="POST" action="{{ route('admin.users.store') }}" autocomplete="off" class="space-y-3 text-sm">
            @csrf
            <input name="name" type="text" required placeholder="Nama Lengkap *" value="{{ old('name') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <input name="email" type="email" required autocomplete="new-email" placeholder="Alamat Email *" value="{{ old('email') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <input name="password" type="password" required autocomplete="new-password" placeholder="Kata Sandi (min. 8 karakter) *" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <select name="role" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                @foreach($roles as $role)
                    <option value="{{ $role }}" @selected(old('role') === $role)>{{ strtoupper($role) }}</option>
                @endforeach
            </select>
            <input name="company_name" type="text" placeholder="Nama Perusahaan" value="{{ old('company_name') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <input name="phone" type="text" placeholder="No. Telepon" value="{{ old('phone') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <button type="submit" class="w-full rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-semibold py-2">Tambah Pengguna</button>
        </form>
    </div>
</div>
@endsection
