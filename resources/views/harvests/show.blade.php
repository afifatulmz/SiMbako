@extends('layouts.app')

@section('title', 'Nota '.$harvest->note_number)

@section('content')
@php
    $sorted = $harvest->sortedWeight();
    $variance = $harvest->weightVariance();
@endphp
<div class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <span class="font-mono text-xs font-bold text-emerald-700">{{ $harvest->note_number }}</span>
            <h1 class="text-2xl font-bold text-neutral-900">Detail Setoran &amp; Sortasi Panen</h1>
            <p class="text-sm text-neutral-500">
                <x-relation-label :model="$harvest->field?->farmer" attribute="full_name" /> • <x-relation-label :model="$harvest->field" /> • {{ $harvest->harvest_date?->translatedFormat('d M Y') ?? '—' }}
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('harvests.pdf', $harvest) }}" target="_blank" class="rounded-xl border border-neutral-300 bg-white px-4 py-2 text-xs font-semibold text-neutral-800">
                Cetak Nota PDF
            </a>
            @can('create', \App\Models\Inspection::class)
                <a href="{{ route('inspections.create', ['harvest_id' => $harvest->id]) }}" class="rounded-xl bg-emerald-700 px-4 py-2 text-xs font-semibold text-white">
                    + Input Grading Multi-Item
                </a>
            @endcan
            @can('delete', $harvest)
                <form method="POST" action="{{ route('harvests.destroy', $harvest) }}" onsubmit="return confirm('Arsipkan nota panen ini? Nota akan dinonaktifkan dari daftar aktif, sementara riwayat sortasi tetap tersimpan aman.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-xl border border-rose-200 bg-white px-4 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50">Hapus Nota</button>
                </form>
            @endcan
        </div>
    </div>

    <div class="grid gap-4 md:grid-cols-4">
        <div class="rounded-2xl border border-neutral-200 bg-white p-4 shadow-xs">
            <p class="text-xs text-neutral-500">Bobot Bruto Setor</p>
            <p class="mt-1 text-2xl font-bold text-neutral-900">{{ number_format((float) $harvest->weight_kg, 2, ',', '.') }} kg</p>
        </div>
        <div class="rounded-2xl border border-neutral-200 bg-white p-4 shadow-xs">
            <p class="text-xs text-neutral-500">Total Bersih Sortasi</p>
            <p class="mt-1 text-2xl font-bold text-emerald-700">{{ number_format($sorted, 2, ',', '.') }} kg</p>
        </div>
        <div class="rounded-2xl border border-neutral-200 bg-white p-4 shadow-xs">
            <p class="text-xs text-neutral-500">Selisih / Susut / Sisa</p>
            <p class="mt-1 text-2xl font-bold text-amber-700">{{ number_format($variance, 2, ',', '.') }} kg</p>
        </div>
        <div class="rounded-2xl border border-neutral-200 bg-white p-4 shadow-xs">
            <p class="text-xs text-neutral-500">Tahap Petik / Varietas</p>
            <p class="mt-1 text-lg font-bold capitalize text-neutral-900">{{ $harvest->leaf_stage }} • <x-relation-label :model="$harvest->field?->variety" attribute="code" /></p>
        </div>
    </div>

    <div class="overflow-x-auto rounded-2xl border border-neutral-200 bg-white shadow-xs">
        <div class="border-b border-neutral-200 px-5 py-3">
            <h2 class="font-semibold text-neutral-900">Rincian Item Inspeksi &amp; Grading Mutu</h2>
        </div>
        <table class="w-full text-left text-sm">
            <thead class="border-b border-neutral-200 bg-neutral-50 text-xs text-neutral-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Waktu</th>
                    <th class="px-4 py-3">Kondisi</th>
                    <th class="px-4 py-3">Bagian Daun</th>
                    <th class="px-4 py-3">Grade</th>
                    <th class="px-4 py-3 text-right">Bobot</th>
                    <th class="px-4 py-3 text-right">Kelembaban</th>
                    <th class="px-4 py-3 text-right">Keutuhan</th>
                    <th class="px-4 py-3">Foto</th>
                    @can('create', \App\Models\Inspection::class)
                        <th class="px-4 py-3 text-right">Aksi</th>
                    @endcan
                </tr>
            </thead>
            <tbody>
                @forelse ($harvest->inspections as $item)
                    <tr class="border-b border-neutral-100 last:border-0">
                        <td class="px-4 py-3 text-xs">{{ $item->inspected_at->translatedFormat('d M Y H:i') }}</td>
                        <td class="px-4 py-3 capitalize">{{ $item->tobacco_condition }}</td>
                        <td class="px-4 py-3 capitalize font-medium">{{ $item->leaf_position }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-bold
                                {{ ['A' => 'bg-emerald-100 text-emerald-800', 'B' => 'bg-sky-100 text-sky-800', 'C' => 'bg-amber-100 text-amber-800'][$item->grade] ?? 'bg-neutral-100 text-neutral-700' }}">
                                Grade {{ $item->grade }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right font-semibold">{{ number_format((float) $item->weight_kg, 2, ',', '.') }} kg</td>
                        <td class="px-4 py-3 text-right">{{ $item->moisture_pct !== null ? $item->moisture_pct.'%' : '—' }}</td>
                        <td class="px-4 py-3 text-right">{{ $item->leaf_integrity !== null ? $item->leaf_integrity.'%' : '—' }}</td>
                        <td class="px-4 py-3">
                            @if ($item->photo_path)
                                <a href="{{ asset('storage/'.$item->photo_path) }}" target="_blank" class="text-xs font-medium text-sky-700 hover:underline">Lihat Foto</a>
                            @else
                                <span class="text-xs text-neutral-400">—</span>
                            @endif
                        </td>
                        @can('delete', $item)
                            <td class="px-4 py-3 text-right">
                                <form method="POST" action="{{ route('inspections.destroy', $item) }}" onsubmit="return confirm('Arsipkan baris sortasi ini? Data akan dinonaktifkan dari daftar aktif, sementara histori tetap tersimpan aman.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-medium text-rose-600 hover:underline">Hapus</button>
                                </form>
                            </td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="9" class="px-4 py-6 text-center text-neutral-400">Belum ada hasil sortasi grading.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
