@extends('layouts.app')

@section('title', 'Katalog Varietas')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900">Katalog Varietas Tembakau Jember</h1>
            <p class="text-sm text-neutral-500">Data varietas lokal beserta lama masa tanam untuk kalkulasi jadwal panen.</p>
        </div>
        @can('create', \App\Models\Variety::class)
            <a href="{{ route('varieties.create') }}" class="rounded-xl bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">+ Tambah Varietas</a>
        @endcan
    </div>

    <div class="grid gap-4 md:grid-cols-3">
        @forelse ($varieties as $variety)
            <div class="flex flex-col justify-between rounded-2xl border border-neutral-200 bg-white p-5 shadow-xs">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="rounded-lg bg-emerald-100 px-2.5 py-1 font-mono text-xs font-bold text-emerald-800">{{ $variety->code }}</span>
                        <span class="text-xs {{ $variety->is_active ? 'text-emerald-700' : 'text-neutral-400' }}">
                            {{ $variety->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <h2 class="mt-3 text-lg font-bold text-neutral-900">{{ $variety->name }}</h2>
                    <p class="mt-1 text-xs font-medium text-sky-700">Masa tanam: {{ $variety->duration_days ?? 90 }} hari • {{ $variety->fields_count }} lahan</p>
                    @if ($variety->characteristics)
                        <p class="mt-2 text-sm text-neutral-600">{{ $variety->characteristics }}</p>
                    @endif
                    @if ($variety->ideal_conditions)
                        <p class="mt-2 rounded-xl bg-neutral-50 p-2.5 text-xs text-neutral-500">
                            <span class="font-semibold text-neutral-700">Kondisi ideal:</span> {{ $variety->ideal_conditions }}
                        </p>
                    @endif
                </div>

                @can('update', $variety)
                    <div class="mt-4 flex items-center justify-end gap-3 border-t border-neutral-100 pt-3">
                        <a href="{{ route('varieties.edit', $variety) }}" class="text-xs font-semibold text-emerald-700 hover:underline">Edit</a>
                        <form method="POST" action="{{ route('varieties.destroy', $variety) }}" onsubmit="return confirm('Arsipkan varietas ini? Data akan dinonaktifkan dari pilihan aktif, sementara riwayat transaksi yang sudah tercatat tetap tersimpan aman.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-medium text-rose-600 hover:underline">Hapus</button>
                        </form>
                    </div>
                @endcan
            </div>
        @empty
            <div class="rounded-2xl border border-neutral-200 bg-white p-8 text-center text-sm text-neutral-400 md:col-span-3">
                Belum ada data varietas tembakau.
            </div>
        @endforelse
    </div>
</div>
@endsection
