@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-stone-900">Dashboard Kemitraan</h1>
            <p class="text-sm text-stone-600">
                Ringkasan operasional tembakau bulan {{ now()->translatedFormat('F Y') }}
                @if ($activeSeason)
                    • Musim Aktif: <span class="font-semibold text-emerald-800">{{ $activeSeason->name }}</span>
                @endif
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            @can('create', \App\Models\Farmer::class)
                <a href="{{ route('farmers.create') }}" class="rounded-xl bg-emerald-800 px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-emerald-700">+ Daftarkan Petani</a>
            @endcan
            @can('create', \App\Models\Field::class)
                <a href="{{ route('fields.create') }}" class="rounded-xl border border-emerald-800 bg-white px-4 py-2 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-50">+ Lahan Baru</a>
            @endcan
            @can('create', \App\Models\Harvest::class)
                <a href="{{ route('harvests.create') }}" class="rounded-xl bg-amber-600 px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-amber-700">+ Setoran Panen</a>
            @endcan
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
        @php
            $cards = [
                ['Petani Aktif', number_format($stats['farmers']), 'Mitra terverifikasi', 'text-emerald-800', 'bg-emerald-100 text-emerald-800', 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
                ['Lahan Disetujui', number_format($stats['fields']), 'Siap & sedang tanam', 'text-emerald-800', 'bg-emerald-100 text-emerald-800', 'M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7'],
                ['Menunggu Verifikasi', number_format($stats['pendingFields']), 'Lahan perlu dicek', 'text-amber-700', 'bg-amber-100 text-amber-700', 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
                ['Panen Bulan Ini', number_format($stats['harvestWeight'], 0, ',', '.').' kg', 'Bobot bruto setor', 'text-stone-900', 'bg-stone-100 text-stone-700', 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2'],
                ['Jadwal Terlambat', number_format($stats['overdueSchedules']), 'Perlu realisasi kebun', 'text-rose-700', 'bg-rose-100 text-rose-700', 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z'],
            ];
        @endphp
        @foreach ($cards as [$label, $value, $hint, $tone, $iconBg, $icon])
            <div class="rounded-xl border border-stone-200 bg-white p-4 shadow-sm">
                <div class="flex items-start justify-between gap-2">
                    <p class="text-xs font-medium text-stone-500">{{ $label }}</p>
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ $iconBg }}">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/>
                        </svg>
                    </span>
                </div>
                <p class="mt-2 text-2xl font-bold tracking-tight {{ $tone }}">{{ $value }}</p>
                <p class="mt-1 text-[11px] text-stone-500">{{ $hint }}</p>
            </div>
        @endforeach
    </div>

    @if ($warehouseSummary->isNotEmpty())
        <div class="rounded-xl border border-stone-200 bg-white shadow-sm">
            <div class="border-b border-stone-200 px-5 py-4">
                <h2 class="font-semibold text-stone-900">Rekapitulasi Lintas Gudang (Admin Operator)</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-stone-100 text-xs text-stone-600 uppercase">
                        <tr>
                            <th class="px-4 py-3">Kode</th>
                            <th class="px-4 py-3">Gudang Mitra</th>
                            <th class="px-4 py-3">Kecamatan</th>
                            <th class="px-4 py-3 text-right">Petani</th>
                            <th class="px-4 py-3 text-right">Lahan</th>
                            <th class="px-4 py-3 text-right">Total Pasokan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($warehouseSummary as $wh)
                            <tr class="hover:bg-stone-50">
                                <td class="px-4 py-3 font-mono text-xs text-stone-600">{{ $wh->code }}</td>
                                <td class="px-4 py-3 font-semibold text-stone-900">{{ $wh->name }}</td>
                                <td class="px-4 py-3 text-stone-600">{{ $wh->district?->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-right">{{ $wh->farmers_count }}</td>
                                <td class="px-4 py-3 text-right">{{ $wh->fields_count }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-emerald-800">{{ number_format((float) ($wh->harvests_sum_weight_kg ?? 0), 2, ',', '.') }} kg</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div class="rounded-xl border border-stone-200 bg-white p-5 shadow-sm">
                <h2 class="mb-4 font-semibold text-stone-900">Pasokan per Tahap Petik Daun</h2>
                @php
                    $stages = ['kaki' => 'Daun Kaki', 'tengah' => 'Daun Tengah', 'pucuk' => 'Daun Pucuk'];
                    $maxStage = max(1, (float) ($supplyByStage ? max($supplyByStage) : 0));
                @endphp
                <div class="space-y-4">
                    @foreach ($stages as $key => $label)
                        @php $total = (float) ($supplyByStage[$key] ?? 0); @endphp
                        <div>
                            <div class="mb-1.5 flex justify-between text-sm">
                                <span class="font-medium text-stone-700">{{ $label }}</span>
                                <span class="font-bold text-emerald-800">{{ number_format($total, 2, ',', '.') }} kg</span>
                            </div>
                            <div class="h-3 overflow-hidden rounded-full bg-stone-100">
                                <div class="h-3 rounded-full bg-emerald-700 transition-all" style="width: {{ $total > 0 ? max(4, $total / $maxStage * 100) : 0 }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div class="rounded-xl border border-stone-200 bg-white p-5 shadow-sm">
                    <h2 class="mb-3 font-semibold text-stone-900">Pasokan per Kecamatan</h2>
                    <ul class="divide-y divide-stone-100 text-sm">
                        @forelse ($supplyByDistrict as $row)
                            <li class="flex items-center justify-between py-2">
                                <span class="text-stone-700">{{ $row->district_name }}</span>
                                <span class="font-semibold text-stone-900">{{ number_format((float) $row->total, 2, ',', '.') }} kg</span>
                            </li>
                        @empty
                            <li class="py-2 text-xs text-stone-400">Belum ada data pasokan.</li>
                        @endforelse
                    </ul>
                </div>

                <div class="rounded-xl border border-stone-200 bg-white p-5 shadow-sm">
                    <h2 class="mb-3 font-semibold text-stone-900">Pasokan per Varietas &amp; Grade</h2>
                    <ul class="divide-y divide-stone-100 text-sm">
                        @forelse ($supplyByVariety as $row)
                            <li class="flex items-center justify-between py-2">
                                <span class="text-stone-700">{{ $row->variety_name }}</span>
                                <span class="font-semibold text-stone-900">{{ number_format((float) $row->total, 2, ',', '.') }} kg</span>
                            </li>
                        @empty
                            <li class="py-2 text-xs text-stone-400">Belum ada data varietas.</li>
                        @endforelse
                    </ul>
                    <div class="mt-4 flex flex-wrap gap-2 border-t border-stone-100 pt-3 text-xs">
                        @foreach (['A' => 'bg-emerald-100 text-emerald-800 border-emerald-200', 'B' => 'bg-amber-100 text-amber-800 border-amber-200', 'C' => 'bg-stone-100 text-stone-700 border-stone-200'] as $grade => $badge)
                            <span class="rounded-full border px-2.5 py-1 font-semibold {{ $badge }}">
                                Grade {{ $grade }}: {{ number_format((float) ($supplyByGrade[$grade] ?? 0), 1, ',', '.') }} kg
                            </span>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="rounded-xl border border-stone-200 bg-white p-5 shadow-sm">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="font-semibold text-stone-900">Jadwal Kebun Terdekat</h2>
                    <a href="{{ route('schedules.index') }}" class="text-xs font-semibold text-emerald-800 hover:underline">Lihat Semua</a>
                </div>
                <ul class="divide-y divide-stone-100 text-sm">
                    @forelse ($upcomingSchedules as $schedule)
                        @php $eff = $schedule->effectiveStatus(); @endphp
                        <li class="py-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <p class="truncate font-medium text-stone-800">{{ $schedule->stage_name }}</p>
                                <x-status-badge :status="$eff" />
                            </div>
                            <p class="mt-0.5 text-xs text-stone-500">
                                {{ $schedule->field?->name }} • Target {{ $schedule->planned_date->translatedFormat('d M Y') }}
                            </p>
                        </li>
                    @empty
                        <li class="py-2 text-xs text-stone-400">Belum ada jadwal aktif.</li>
                    @endforelse
                </ul>
            </div>

            <div class="rounded-xl border border-stone-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 font-semibold text-stone-900">Grading Terbaru</h2>
                <ul class="divide-y divide-stone-100 text-sm">
                    @forelse ($recentInspections as $inspection)
                        <li class="flex items-center justify-between gap-2 py-2.5">
                            <div class="min-w-0">
                                <p class="truncate font-medium text-stone-800">{{ $inspection->harvest?->field?->farmer?->full_name ?? '—' }}</p>
                                <p class="text-xs text-stone-500">
                                    {{ $inspection->inspected_at->translatedFormat('d M H:i') }} •
                                    <span class="capitalize">{{ $inspection->leaf_position }}</span> ({{ number_format((float) $inspection->weight_kg, 1, ',', '.') }} kg)
                                </p>
                            </div>
                            <span class="shrink-0 rounded-full border px-2.5 py-0.5 text-xs font-bold
                                {{ ['A' => 'bg-emerald-100 text-emerald-800 border-emerald-200', 'B' => 'bg-amber-100 text-amber-800 border-amber-200', 'C' => 'bg-stone-100 text-stone-700 border-stone-200'][$inspection->grade] ?? 'bg-stone-100 text-stone-700 border-stone-200' }}">
                                Grade {{ $inspection->grade ?? '-' }}
                            </span>
                        </li>
                    @empty
                        <li class="py-2 text-xs text-stone-400">Belum ada data inspeksi.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>

    <div class="rounded-xl border border-stone-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-stone-200 px-5 py-4">
            <h2 class="font-semibold text-stone-900">Setoran Panen Terbaru</h2>
            <a href="{{ route('harvests.index') }}" class="text-xs font-semibold text-emerald-800 hover:underline">Lihat semua</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-stone-100 text-xs text-stone-600 uppercase">
                    <tr>
                        <th class="px-4 py-3">No. Nota</th>
                        <th class="px-4 py-3">Petani</th>
                        <th class="px-4 py-3">Lahan</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Petikan</th>
                        <th class="px-4 py-3 text-right">Bruto</th>
                        <th class="px-4 py-3 text-right">Sortasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($recentHarvests as $harvest)
                        <tr class="hover:bg-stone-50">
                            <td class="px-4 py-3 font-mono text-xs">
                                <a href="{{ route('harvests.show', $harvest) }}" class="font-semibold text-emerald-800 hover:underline">{{ $harvest->note_number }}</a>
                            </td>
                            <td class="px-4 py-3 font-medium text-stone-900">{{ $harvest->field?->farmer?->full_name ?? '—' }}</td>
                            <td class="px-4 py-3 text-stone-600">{{ $harvest->field?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-stone-600">{{ $harvest->harvest_date->translatedFormat('d M Y') }}</td>
                            <td class="px-4 py-3 capitalize text-stone-700">{{ $harvest->leaf_stage }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-stone-900">{{ number_format((float) $harvest->weight_kg, 2, ',', '.') }} kg</td>
                            <td class="px-4 py-3 text-right font-medium text-emerald-800">{{ number_format($harvest->sortedWeight(), 2, ',', '.') }} kg</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-6 text-center text-stone-400">Belum ada data panen.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
