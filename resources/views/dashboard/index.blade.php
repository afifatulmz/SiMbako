@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="space-y-6">

    {{-- Header halaman --}}
    <div class="flex flex-wrap items-end justify-between gap-2">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900">Dashboard</h1>
            <p class="text-sm text-neutral-500">Ringkasan kemitraan tembakau bulan {{ now()->translatedFormat('F Y') }}</p>
        </div>
        <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">Mode demo — belum login</span>
    </div>

    {{-- Kartu statistik --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @php
            $cards = [
                ['Petani Mitra', number_format($stats['farmers']), 'Aktif terdaftar', 'text-emerald-700'],
                ['Lahan Disetujui', number_format($stats['fields']), 'Siap tanam', 'text-sky-700'],
                ['Menunggu Verifikasi', number_format($stats['pendingFields']), 'Perlu petugas lapangan', 'text-amber-700'],
                ['Panen Bulan Ini', number_format($stats['harvestWeight'], 0, ',', '.') . ' kg', 'Total semua petikan', 'text-violet-700'],
            ];
        @endphp
        @foreach ($cards as [$label, $value, $hint, $tone])
            <div class="rounded-2xl border border-neutral-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-neutral-500">{{ $label }}</p>
                <p class="mt-1 text-3xl font-bold {{ $tone }}">{{ $value }}</p>
                <p class="mt-1 text-xs text-neutral-400">{{ $hint }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

        {{-- Grafik pasokan per petikan daun --}}
        <div class="rounded-2xl border border-neutral-200 bg-white p-5 shadow-sm lg:col-span-2">
            <h2 class="mb-4 font-semibold text-neutral-900">Pasokan per Petikan Daun</h2>
            @php
                $stages = ['kaki' => 'Daun Kaki', 'tengah' => 'Daun Tengah', 'pucuk' => 'Daun Pucuk'];
                $max = max(1, ...array_map(fn ($v) => (float) $v, $supplyByStage ?: ['kaki' => 1]));
            @endphp
            <div class="space-y-4">
                @foreach ($stages as $key => $label)
                    @php $total = (float) ($supplyByStage[$key] ?? 0); @endphp
                    <div>
                        <div class="mb-1 flex justify-between text-sm">
                            <span>{{ $label }}</span>
                            <span class="font-semibold">{{ number_format($total, 0, ',', '.') }} kg</span>
                        </div>
                        <div class="h-3 overflow-hidden rounded-full bg-neutral-100">
                            <div class="h-3 rounded-full bg-emerald-600 transition-all"
                                 style="width: {{ $total > 0 ? max(4, $total / $max * 100) : 0 }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
            @if (empty($supplyByStage))
                <p class="mt-4 text-sm text-neutral-400">Belum ada data panen bulan ini.</p>
            @endif
        </div>

        {{-- Inspeksi terbaru --}}
        <div class="rounded-2xl border border-neutral-200 bg-white p-5 shadow-sm">
            <h2 class="mb-4 font-semibold text-neutral-900">Grading Terbaru</h2>
            <ul class="space-y-3 text-sm">
                @forelse ($recentInspections as $inspection)
                    <li class="flex items-center justify-between gap-2 border-b border-neutral-100 pb-2 last:border-0">
                        <div class="min-w-0">
                            <p class="truncate font-medium">{{ $inspection->harvest?->field?->farmer?->full_name ?? '—' }}</p>
                            <p class="text-xs text-neutral-500">
                                {{ $inspection->inspected_at->translatedFormat('d M H:i') }} •
                                <span class="capitalize">{{ $inspection->leaf_position }}</span>
                            </p>
                        </div>
                        @if ($inspection->grade)
                            <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-bold
                                {{ ['A' => 'bg-emerald-100 text-emerald-800', 'B' => 'bg-sky-100 text-sky-800', 'C' => 'bg-amber-100 text-amber-800'][$inspection->grade] ?? 'bg-neutral-100 text-neutral-700' }}">
                                Grade {{ $inspection->grade }}
                            </span>
                        @else
                            <span class="text-xs text-neutral-400">belum</span>
                        @endif
                    </li>
                @empty
                    <li class="text-sm text-neutral-400">Belum ada data inspeksi.</li>
                @endforelse
            </ul>
        </div>
    </div>

    {{-- Panen terbaru --}}
    <div class="rounded-2xl border border-neutral-200 bg-white p-5 shadow-sm">
        <h2 class="mb-4 font-semibold text-neutral-900">Panen Terbaru</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-neutral-200 text-xs text-neutral-500 uppercase">
                    <tr>
                        <th class="px-3 py-2">Petani</th>
                        <th class="px-3 py-2">Lahan</th>
                        <th class="px-3 py-2">Tanggal</th>
                        <th class="px-3 py-2">Petikan</th>
                        <th class="px-3 py-2 text-right">Bobot</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentHarvests as $harvest)
                        <tr class="border-b border-neutral-100 last:border-0">
                            <td class="px-3 py-2 font-medium">{{ $harvest->field?->farmer?->full_name ?? '—' }}</td>
                            <td class="px-3 py-2">{{ $harvest->field?->name ?? '—' }}</td>
                            <td class="px-3 py-2">{{ $harvest->harvest_date->translatedFormat('d M Y') }}</td>
                            <td class="px-3 py-2"><span class="capitalize">{{ $harvest->leaf_stage }}</span></td>
                            <td class="px-3 py-2 text-right font-semibold">{{ number_format($harvest->weight_kg, 2, ',', '.') }} kg</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-3 py-6 text-center text-neutral-400">Belum ada data panen.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
