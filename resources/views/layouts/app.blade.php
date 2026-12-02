<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'CargoTrace') — Platform Pelacakan Pengiriman Global</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
</head>
<body class="font-sans bg-gradient-to-br from-sky-100/80 via-sky-50 to-cyan-50/70 text-slate-800 min-h-screen flex antialiased">
    @auth
        @php
            $unreadCount = auth()->user()->notifications()->whereNull('read_at')->count();
            $navLinkClass = fn (bool $active): string => $active
                ? 'flex items-center gap-3 px-3.5 py-2.5 rounded-xl bg-white text-sky-600 font-bold shadow-md shadow-sky-900/10'
                : 'flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-white/90 hover:text-white hover:bg-white/15 font-medium transition';
        @endphp

        <!-- Sidebar Biru Langit Estetik -->
        <aside id="sidebarNav" class="fixed inset-y-0 left-0 z-40 w-64 bg-gradient-to-b from-sky-500 via-sky-500 to-cyan-600 text-white flex flex-col shadow-xl shadow-sky-900/10 transform -translate-x-full md:translate-x-0 md:static transition-transform duration-200">
            <div class="px-5 py-5 border-b border-white/20 flex items-center justify-between">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-2xl bg-white text-sky-600 font-extrabold text-lg shadow-sm">CT</span>
                    <div>
                        <span class="block font-extrabold text-lg leading-none tracking-tight text-white">CargoTrace</span>
                        <span class="text-[11px] text-sky-100 font-medium">Pelacakan Global</span>
                    </div>
                </a>
                <button type="button" onclick="toggleSidebar()" class="md:hidden text-white hover:text-sky-100 text-xl">&times;</button>
            </div>

            <div class="mx-3 mt-4 p-3 rounded-2xl bg-white/15 backdrop-blur-sm border border-white/20">
                <p class="text-xs font-bold text-white truncate">{{ auth()->user()->name }}</p>
                <div class="flex items-center justify-between mt-1.5">
                    <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-white text-sky-700">
                        {{ auth()->user()->role }}
                    </span>
                    <span class="text-[10px] text-sky-100">Aktif</span>
                </div>
            </div>

            <nav class="flex-1 px-3 py-4 space-y-1 text-sm overflow-y-auto">
                <a href="{{ route('dashboard') }}" class="{{ $navLinkClass(request()->routeIs('dashboard')) }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-4 0h4"/></svg>
                    <span>Dasbor</span>
                </a>
                <a href="{{ route('shipments.index') }}" class="{{ $navLinkClass(request()->routeIs('shipments.*')) }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10"/></svg>
                    <span>Pengiriman</span>
                </a>
                @if(auth()->user()->isStaff())
                    <div class="pt-4 pb-1 px-3 text-[10px] font-bold uppercase tracking-widest text-sky-100/80">Operasional</div>
                    <a href="{{ route('reports.index') }}" class="{{ $navLinkClass(request()->routeIs('reports.*')) }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span>Laporan</span>
                    </a>
                    <a href="{{ route('exceptions.index') }}" class="{{ $navLinkClass(request()->routeIs('exceptions.*')) }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.65 18.5h16.7a1 1 0 00.86-1.5l-7.5-13a1 1 0 00-1.72 0z"/></svg>
                        <span>Kendala</span>
                    </a>
                    <a href="{{ route('carriers.index') }}" class="{{ $navLinkClass(request()->routeIs('carriers.*')) }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zm10 0a2 2 0 11-4 0 2 2 0 014 0zM13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10m10 0H9m4 0h2m4 0h1a1 1 0 001-1v-4.5a1 1 0 00-.293-.707l-2.5-2.5A1 1 0 0017.5 7H13"/></svg>
                        <span>Ekspedisi</span>
                    </a>
                    <a href="{{ route('locations.index') }}" class="{{ $navLinkClass(request()->routeIs('locations.*')) }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span>Lokasi</span>
                    </a>
                @endif
                @if(auth()->user()->isAdmin())
                    <div class="pt-4 pb-1 px-3 text-[10px] font-bold uppercase tracking-widest text-sky-100/80">Administrator</div>
                    <a href="{{ route('admin.users') }}" class="{{ $navLinkClass(request()->routeIs('admin.users')) }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-4-4h-1m-4 6H2v-2a4 4 0 014-4h7a4 4 0 014 4v2zm-5-10a4 4 0 11-8 0 4 4 0 018 0zm6 2a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span>Pengguna</span>
                    </a>
                    <a href="{{ route('admin.audit-logs') }}" class="{{ $navLinkClass(request()->routeIs('admin.audit-logs')) }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span>Log Audit</span>
                    </a>
                    <a href="{{ route('admin.settings') }}" class="{{ $navLinkClass(request()->routeIs('admin.settings')) }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317a1.724 1.724 0 013.35 0 1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span>Pengaturan</span>
                    </a>
                @endif
                <div class="pt-4 pb-1 px-3 text-[10px] font-bold uppercase tracking-widest text-sky-100/80">Informasi</div>
                <a href="{{ route('notifications.index') }}" class="{{ $navLinkClass(request()->routeIs('notifications.*')) }} justify-between">
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6 6 0 10-12 0v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                        <span>Notifikasi</span>
                    </span>
                    @if($unreadCount > 0)
                        <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold leading-none text-white bg-rose-500 rounded-full">{{ $unreadCount }}</span>
                    @endif
                </a>
            </nav>

            <div class="p-4 border-t border-white/20">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full flex items-center justify-center gap-2 px-3 py-2.5 rounded-xl bg-white/20 hover:bg-rose-500 text-white text-sm font-semibold transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h6a2 2 0 012 2v1"/></svg>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        <div class="flex-1 flex flex-col min-w-0">
            <!-- Mobile Topbar -->
            <header class="md:hidden bg-sky-500 text-white px-4 py-3 flex items-center justify-between shadow">
                <button type="button" onclick="toggleSidebar()" class="px-3 py-1.5 rounded-lg bg-white/20 text-sm font-semibold">Menu</button>
                <span class="font-bold">CargoTrace</span>
                <a href="{{ route('notifications.index') }}" class="text-xs px-2.5 py-1 rounded-lg bg-white/20">Notifikasi ({{ $unreadCount }})</a>
            </header>

            <main class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
                @if(session('success'))
                    <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 shadow-sm">
                        {{ session('success') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 shadow-sm">
                        <p class="font-semibold mb-1">Mohon periksa kesalahan berikut:</p>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>

            <footer class="border-t border-sky-200/80 bg-white/70 backdrop-blur text-xs text-slate-500 py-4">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-wrap justify-between gap-2">
                    <span>CargoTrace &bull; Platform Visibilitas &amp; Pelacakan Pengiriman Global</span>
                    <span>Peta &copy; Kontributor OpenStreetMap &bull; Cuaca via Open-Meteo</span>
                </div>
            </footer>
        </div>
    @else
        <div class="flex-1 flex flex-col justify-between bg-gradient-to-br from-sky-400 via-sky-200 to-cyan-100">
            <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
                @if($errors->any())
                    <div class="max-w-md mx-auto mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        <p class="font-semibold mb-1">Mohon periksa kesalahan berikut:</p>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @yield('content')
            </main>
        </div>
    @endauth

    <script>
    function toggleSidebar() {
        const el = document.getElementById('sidebarNav');
        if (el) el.classList.toggle('-translate-x-full');
    }
    </script>
    @stack('scripts')
</body>
</html>
