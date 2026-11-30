@extends('layouts.app')

@section('title', 'Notifikasi')

@section('content')
<div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Notifikasi Aplikasi</h1>
            <p class="text-xs text-slate-500">Pemberitahuan pembaruan status pengiriman dan laporan kendala.</p>
        </div>
        <form method="POST" action="{{ route('notifications.readAll') }}">
            @csrf
            <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-medium hover:bg-slate-100">Tandai Semua Dibaca</button>
        </form>
    </div>

    <div class="divide-y divide-slate-100">
        @forelse($notifications as $n)
            <div class="px-5 py-4 flex items-start justify-between gap-4 {{ $n->read_at ? 'bg-white' : 'bg-sky-50/50' }}">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-bold px-2 py-0.5 rounded bg-slate-100 text-slate-700">{{ $n->type }}</span>
                        <span class="font-semibold text-sm text-slate-900">{{ $n->title }}</span>
                        @if(! $n->read_at)
                            <span class="h-2 w-2 rounded-full bg-sky-600"></span>
                        @endif
                    </div>
                    <p class="text-sm text-slate-600 mt-1">{{ $n->message }}</p>
                    <p class="text-xs text-slate-400 mt-1">
                        {{ $n->created_at->diffForHumans() }}
                        @if($n->shipment)
                            &bull; <a href="{{ route('shipments.show', $n->shipment) }}" class="text-sky-600 hover:underline">{{ $n->shipment->shipment_number }}</a>
                        @endif
                    </p>
                </div>
                @if(! $n->read_at)
                    <form method="POST" action="{{ route('notifications.read', $n) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="text-xs text-sky-600 hover:underline font-medium">Tandai dibaca</button>
                    </form>
                @endif
            </div>
        @empty
            <p class="px-5 py-8 text-center text-sm text-slate-500">Belum ada notifikasi.</p>
        @endforelse
    </div>

    <div class="p-4">{{ $notifications->links() }}</div>
</div>
@endsection
