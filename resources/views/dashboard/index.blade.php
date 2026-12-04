@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900">Dashboard</h1>
            <p class="text-sm text-neutral-500">
                Ringkasan kemitraan tembakau bulan {{ now()->translatedFormat('F Y') }}
                @if ($activeSeason)
                    • Musim Aktif: <span class="font-medium text-emerald-700">{{ $activeSeason->name }}</span>
                @endif
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            @can('create', \App\Models\Farmer::class)
                <a href="{{ route('farmers.create') }}" class="rounded-xl bg-emerald-700 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-800">+ Petani</a>
            @endcan
            @can('create', \App\Models\Field::class)
                <a href="{{ route('fields.create') }}" class="rounded-xl border border-emerald-700 px-3.5 py-2 text-xs font-semibold text-emerald-800 hover:bg-emerald-50">+ Lahan</a>
            @endcan
            @can('create', \App\Models\Harvest::class)
                <a href="{{ route('harvests.create') }}" class="rounded-xl bg-neutral-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-neutral-800">+ Setoran Panen</a>
            @endcan
        </div>
    </div>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-5">
        @php
            $cards = [
                ['Petani Aktif', number_format($stats['farmers']), 'Mitra terverifikasi', 'text-emerald-700'],
                ['Lahan Disetujui', number_format($stats['fields']), 'Siap & sedang tanam', 'text-sky-700'],
                ['Menunggu Verifikasi', number_format($stats['pendingFields']), 'Lahan perlu dicek', 'text-amber-700'],
                ['Panen Bulan Ini', number_format($stats['harvestWeight'], 0, ',', '.').' kg', 'Bobot bruto setor', 'text-violet-700'],
                ['Jadwal Terlambat', number_format($stats['overdueSchedules']), 'Perlu realisasi', 'text-rose-700'],
            ];
        @endphp
        @foreach ($cards as [$label, $value, $hint, $tone])
            <div class="rounded-2xl border border-neutral-200 bg-white p-4 shadow-xs">
                <p class="text-xs text-neutral-500">{{ $label }}</p>
                <p class="mt-1 text-2xl font-bold {{ $tone }}">{{ $value }}</p>
                <p class="mt-1 text-[11px] text-neutral-400">{{ $hint }}</p>
            </div>
        @endforeach
    </div>

    @if ($warehouseSummary->isNotEmpty())
        <div class="rounded-2xl border border-neutral-200 bg-white p-5 shadow-xs">
            <h2 class="mb-3 font-semibold text-neutral-900">Rekapitulasi Lintas Gudang (Admin Operator)</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-neutral-200 text-xs text-neutral-500 uppercase">
                        <tr>
                            <th class="px-3 py-2">Kode</th>
                            <th class="px-3 py-2">Gudang Mitra</th>
                            <th class="px-3 py-2">Kecamatan</th>
                            <th class="px-3 py-2 text-right">Petani</th>
                            <th class="px-3 py-2 text-right">Lahan</th>
                            <th class="px-3 py-2 text-right">Total Pasokan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($warehouseSummary as $wh)
                            <tr class="border-b border-neutral-100 last:border-0">
                                <td class="px-3 py-2 font-mono text-xs">{{ $wh->code }}</td>
                                <td class="px-3 py-2 font-medium">{{ $wh->name }}</td>
                                <td class="px-3 py-2">{{ $wh->district?->name ?? '—' }}</td>
                                <td class="px-3 py-2 text-right">{{ $wh->farmers_count }}</td>
                                <td class="px-3 py-2 text-right">{{ $wh->fields_count }}</td>
                                <td class="px-3 py-2 text-right font-semibold">{{ number_format((float) ($wh->harvests_sum_weight_kg ?? 0), 2, ',', '.') }} kg</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Pasokan per Petikan & Grade --}}
        <div class="space-y-6 lg:col-span-2">
            <div class="rounded-2xl border border-neutral-200 bg-white p-5 shadow-xs">
                <h2 class="mb-4 font-semibold text-neutral-900">Pasokan per Tahap Petik Daun</h2>
                @php
                    $stages = ['kaki' => 'Daun Kaki', 'tengah' => 'Daun Tengah', 'pucuk' => 'Daun Pucuk'];
                    $maxStage = max(1, ...array_map(fn ($v) => (float) $v, $supplyByStage ?: [1]));
                @endphp
                <div class="space-y-3">
                    @foreach ($stages as $key => $label)
                        @php $total = (float) ($supplyByStage[$key] ?? 0); @endphp
                        <div>
                            <div class="mb-1 flex justify-between text-sm">
                                <span>{{ $label }}</span>
                                <span class="font-semibold">{{ number_format($total, 2, ',', '.') }} kg</span>
                            </div>
                            <div class="h-2.5 overflow-hidden rounded-full bg-neutral-100">
                                <div class="h-2.5 rounded-full bg-emerald-600" style="width: {{ $total > 0 ? max(4, $total / $maxStage * 100) : 0 }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div class="rounded-2xl border border-neutral-200 bg-white p-5 shadow-xs">
                    <h2 class="mb-3 font-semibold text-neutral-900">Pasokan per Kecamatan</h2>
                    <ul class="space-y-2 text-sm">
                        @forelse ($supplyByDistrict as $row)
                            <li class="flex items-center justify-between border-b border-neutral-100 pb-1.5 last:border-0">
                                <span>{{ $row->district_name }}</span>
                                <span class="font-semibold">{{ number_format((float) $row->total, 2, ',', '.') }} kg</span>
                            </li>
                        @empty
                            <li class="text-xs text-neutral-400">Belum ada data pasokan.</li>
                        @endforelse
                    </ul>
                </div>

                <div class="rounded-2xl border border-neutral-200 bg-white p-5 shadow-xs">
                    <h2 class="mb-3 font-semibold text-neutral-900">Pasokan per Varietas &amp; Grade</h2>
                    <ul class="space-y-2 text-sm">
                        @forelse ($supplyByVariety as $row)
                            <li class="flex items-center justify-between border-b border-neutral-100 pb-1.5 last:border-0">
                                <span>{{ $row->variety_name }}</span>
                                <span class="font-semibold">{{ number_format((float) $row->total, 2, ',', '.') }} kg</span>
                            </li>
                        @empty
                            <li class="text-xs text-neutral-400">Belum ada data varietas.</li>
                        @endforelse
                    </ul>
                    <div class="mt-4 flex gap-2 border-t border-neutral-100 pt-3 text-xs">
                        @foreach (['A' => 'bg-emerald-100 text-emerald-800', 'B' => 'bg-sky-100 text-sky-800', 'C' => 'bg-amber-100 text-amber-800'] as $grade => $badge)
                            <span class="rounded-lg px-2.5 py-1 font-semibold {{ $badge }}">
                                Grade {{ $grade }}: {{ number_format((float) ($supplyByGrade[$grade] ?? 0), 1, ',', '.') }} kg
                            </span>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- Jadwal Terdekat & Inspeksi Terbaru --}}
        <div class="space-y-6">
            <div class="rounded-2xl border border-neutral-200 bg-white p-5 shadow-xs">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="font-semibold text-neutral-900">Jadwal Kebun Terdekat</h2>
                    <a href="{{ route('schedules.index') }}" class="text-xs font-medium text-emerald-700 hover:underline">Semua</a>
                </div>
                <ul class="space-y-3 text-sm">
                    @forelse ($upcomingSchedules as $schedule)
                        @php $eff = $schedule->effectiveStatus(); @endphp
                        <li class="border-b border-neutral-100 pb-2 last:border-0">
                            <div class="flex items-center justify-between gap-2">
                                <p class="truncate font-medium">{{ $schedule->stage_name }}</p>
                                <span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $eff === 'terlambat' ? 'bg-rose-100 text-rose-700' : 'bg-sky-100 text-sky-700' }}">
                                    {{ $eff }}
                                </span>
                            </div>
                            <p class="text-xs text-neutral-500">
                                {{ $schedule->field?->name }} • Target {{ $schedule->planned_date->translatedFormat('d M Y') }}
                            </p>
                        </li>
                    @empty
                        <li class="text-xs text-neutral-400">Belum ada jadwal aktif.</li>
                    @endforelse
                </ul>
            </div>

            <div class="rounded-2xl border border-neutral-200 bg-white p-5 shadow-xs">
                <h2 class="mb-3 font-semibold text-neutral-900">Grading Terbaru</h2>
                <ul class="space-y-3 text-sm">
                    @forelse ($recentInspections as $inspection)
                        <li class="flex items-center justify-between gap-2 border-b border-neutral-100 pb-2 last:border-0">
                            <div class="min-w-0">
                                <p class="truncate font-medium">{{ $inspection->harvest?->field?->farmer?->full_name ?? '—' }}</p>
                                <p class="text-xs text-neutral-500">
                                    {{ $inspection->inspected_at->translatedFormat('d M H:i') }} •
                                    <span class="capitalize">{{ $inspection->leaf_position }}</span> ({{ number_format((float) $inspection->weight_kg, 1, ',', '.') }} kg)
                                </p>
                            </div>
                            <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-bold
                                {{ ['A' => 'bg-emerald-100 text-emerald-800', 'B' => 'bg-sky-100 text-sky-800', 'C' => 'bg-amber-100 text-amber-800'][$inspection->grade] ?? 'bg-neutral-100 text-neutral-700' }}">
                                Grade {{ $inspection->grade ?? '-' }}
                            </span>
                        </li>
                    @empty
                        <li class="text-xs text-neutral-400">Belum ada data inspeksi.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>

    <div class="rounded-2xl border border-neutral-200 bg-white p-5 shadow-xs">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="font-semibold text-neutral-900">Setoran Panen Terbaru</h2>
            <a href="{{ route('harvests.index') }}" class="text-xs font-medium text-emerald-700 hover:underline">Lihat semua</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-neutral-200 text-xs text-neutral-500 uppercase">
                    <tr>
                        <th class="px-3 py-2">No. Nota</th>
                        <th class="px-3 py-2">Petani</th>
                        <th class="px-3 py-2">Lahan</th>
                        <th class="px-3 py-2">Tanggal</th>
                        <th class="px-3 py-2">Petikan</th>
                        <th class="px-3 py-2 text-right">Bruto</th>
                        <th class="px-3 py-2 text-right">Sortasi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentHarvests as $harvest)
                        <tr class="border-b border-neutral-100 last:border-0">
                            <td class="px-3 py-2 font-mono text-xs">
                                <a href="{{ route('harvests.show', $harvest) }}" class="font-semibold text-emerald-700 hover:underline">{{ $harvest->note_number }}</a>
                            </td>
                            <td class="px-3 py-2 font-medium">{{ $harvest->field?->farmer?->full_name ?? '—' }}</td>
                            <td class="px-3 py-2">{{ $harvest->field?->name ?? '—' }}</td>
                            <td class="px-3 py-2">{{ $harvest->harvest_date->translatedFormat('d M Y') }}</td>
                            <td class="px-3 py-2 capitalize">{{ $harvest->leaf_stage }}</td>
                            <td class="px-3 py-2 text-right font-semibold">{{ number_format((float) $harvest->weight_kg, 2, ',', '.') }} kg</td>
                            <td class="px-3 py-2 text-right">{{ number_format($harvest->sortedWeight(), 2, ',', '.') }} kg</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-3 py-6 text-center text-neutral-400">Belum ada data panen.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
