@extends('layouts.app')

@section('title', 'Musim Tanam')

@section('content')
<div class="space-y-6">
    <x-operator-master-tabs />
    <div>
        <h1 class="text-2xl font-bold text-neutral-900">Periode Musim Tanam</h1>
        <p class="text-sm text-neutral-500">Daftar periode musim tanam dan panen tembakau.</p>
    </div>

    @can('create', \App\Models\Season::class)
        <form method="POST" action="{{ route('seasons.store') }}" class="grid gap-3 rounded-2xl border border-neutral-200 bg-white p-4 shadow-xs md:grid-cols-5">
            @csrf
            <input type="text" name="name" placeholder="Contoh: Musim Tanam 2026/2027" required class="rounded-xl border border-neutral-300 px-3 py-2 text-sm md:col-span-2">
            <input type="date" name="start_date" required class="rounded-xl border border-neutral-300 px-3 py-2 text-sm">
            <input type="date" name="end_date" required class="rounded-xl border border-neutral-300 px-3 py-2 text-sm">
            <div class="flex items-center justify-between gap-2">
                <label class="flex items-center gap-2 text-xs font-medium">
                    <input type="checkbox" name="is_active" value="1" class="rounded border-neutral-300 text-emerald-700">
                    Aktif
                </label>
                <button type="submit" class="rounded-xl bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Simpan</button>
            </div>
        </form>
    @endcan

    <div class="overflow-x-auto rounded-2xl border border-neutral-200 bg-white shadow-xs">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-neutral-200 bg-neutral-50 text-xs text-neutral-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Nama Musim</th>
                    <th class="px-4 py-3">Periode</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Lahan / Panen</th>
                    @can('create', \App\Models\Season::class)
                        <th class="px-4 py-3 text-right">Aksi</th>
                    @endcan
                </tr>
            </thead>
            <tbody>
                @forelse ($seasons as $season)
                    <tr class="border-b border-neutral-100 last:border-0">
                        <td class="px-4 py-3 font-medium">{{ $season->name }}</td>
                        <td class="px-4 py-3">{{ $season->start_date->translatedFormat('d M Y') }} – {{ $season->end_date->translatedFormat('d M Y') }}</td>
                        <td class="px-4 py-3">
                            @if ($season->is_active)
                                <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">Aktif</span>
                            @else
                                <span class="rounded-full bg-neutral-100 px-2.5 py-0.5 text-xs text-neutral-600">Arsip</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">{{ $season->fields_count }} / {{ $season->harvests_count }}</td>
                        @can('create', \App\Models\Season::class)
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-2">
                                    @if (! $season->is_active)
                                        <form method="POST" action="{{ route('seasons.update', $season) }}">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="name" value="{{ $season->name }}">
                                            <input type="hidden" name="start_date" value="{{ $season->start_date->toDateString() }}">
                                            <input type="hidden" name="end_date" value="{{ $season->end_date->toDateString() }}">
                                            <input type="hidden" name="is_active" value="1">
                                            <button type="submit" class="text-xs font-medium text-emerald-700 hover:underline">Jadikan Aktif</button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('seasons.destroy', $season) }}" onsubmit="return confirm('Arsipkan musim tanam ini? Data akan dinonaktifkan dari pilihan aktif, sementara riwayat transaksi yang sudah tercatat tetap tersimpan aman.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-medium text-rose-600 hover:underline">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-neutral-400">Belum ada musim tanam.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
