@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="space-y-6">
    {{-- Header & Aksi Cepat --}}
    <div class="flex flex-col gap-4 rounded-2xl border border-stone-200/90 bg-gradient-to-r from-emerald-50/70 via-white to-amber-50/50 p-5 shadow-xs sm:flex-row sm:items-center sm:justify-between">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-xl font-bold tracking-tight text-stone-900 sm:text-2xl">Dashboard Kemitraan</h1>
                @if ($activeSeason)
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                        {{ $activeSeason->name }}
                    </span>
                @endif
            </div>
            <p class="text-sm text-stone-500">
                Ringkasan operasional tembakau bulan {{ now()->translatedFormat('F Y') }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @can('create', \App\Models\Farmer::class)
                <a href="{{ route('farmers.create') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-800 px-3.5 py-2 text-xs font-semibold text-white shadow-xs transition hover:-translate-y-0.5 hover:bg-emerald-700">
                    <span>+ Daftarkan Petani</span>
                </a>
            @endcan
            @can('create', \App\Models\Field::class)
                <a href="{{ route('fields.create') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-800/30 bg-white px-3.5 py-2 text-xs font-semibold text-emerald-900 shadow-2xs transition hover:-translate-y-0.5 hover:bg-emerald-50">
                    <span>+ Lahan Baru</span>
                </a>
            @endcan
            @can('create', \App\Models\Harvest::class)
                <a href="{{ route('harvests.create') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-amber-600 px-3.5 py-2 text-xs font-semibold text-white shadow-xs transition hover:-translate-y-0.5 hover:bg-amber-700">
                    <span>+ Setoran Panen</span>
                </a>
            @endcan
        </div>
    </div>

    {{-- Kartu Statistik Utama --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
        @php
            $cards = [
                ['Petani Aktif', number_format($stats['farmers']), 'Mitra terverifikasi', 'text-emerald-800', 'bg-emerald-50 text-emerald-700 ring-emerald-200/70', 'border-t-emerald-600', 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
                ['Lahan Disetujui', number_format($stats['fields']), 'Siap & sedang tanam', 'text-emerald-800', 'bg-emerald-50 text-emerald-700 ring-emerald-200/70', 'border-t-teal-600', 'M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7'],
                ['Menunggu Verifikasi', number_format($stats['pendingFields']), 'Lahan perlu dicek', 'text-amber-700', 'bg-amber-50 text-amber-700 ring-amber-200/70', 'border-t-amber-500', 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
                ['Panen Bulan Ini', number_format($stats['harvestWeight'], 0, ',', '.').' kg', 'Bobot bruto setor', 'text-stone-900', 'bg-stone-100 text-stone-700 ring-stone-200/70', 'border-t-stone-500', 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2'],
                ['Jadwal Terlambat', number_format($stats['overdueSchedules']), 'Perlu realisasi kebun', 'text-rose-700', 'bg-rose-50 text-rose-700 ring-rose-200/70', 'border-t-rose-500', 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z'],
            ];
        @endphp
        @foreach ($cards as [$label, $value, $hint, $tone, $iconBg, $topBorder, $icon])
            <div class="flex flex-col justify-between rounded-2xl border border-stone-200 border-t-2 {{ $topBorder }} bg-white p-4 shadow-xs transition hover:-translate-y-0.5 hover:border-stone-300 hover:shadow-md">
                <div class="flex items-start justify-between gap-3">
                    <p class="text-xs font-semibold text-stone-500">{{ $label }}</p>
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl ring-1 {{ $iconBg }}">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/>
                        </svg>
                    </span>
                </div>
                <div class="mt-3">
                    <p class="text-2xl font-bold tracking-tight tabular-nums {{ $tone }}">{{ $value }}</p>
                    <p class="mt-1 text-[11px] text-stone-400">{{ $hint }}</p>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Rekapitulasi Lintas Gudang (Khusus Admin Operator) --}}
    @if ($warehouseSummary->isNotEmpty())
        <div class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-xs">
            <div class="flex items-center justify-between border-b border-stone-200 px-5 py-4">
                <div>
                    <h2 class="text-sm font-bold text-stone-900 sm:text-base">Rekapitulasi Lintas Gudang</h2>
                    <p class="text-xs text-stone-500">Ringkasan petani, lahan, dan pasokan seluruh gudang mitra</p>
                </div>
                <span class="rounded-full bg-stone-100 px-2.5 py-1 text-xs font-semibold text-stone-600 tabular-nums">
                    {{ $warehouseSummary->count() }} gudang
                </span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-stone-200 bg-stone-50 text-[11px] font-semibold tracking-wider text-stone-500 uppercase">
                        <tr>
                            <th class="px-5 py-3">Kode</th>
                            <th class="px-5 py-3">Gudang Mitra</th>
                            <th class="px-5 py-3">Kecamatan</th>
                            <th class="px-5 py-3 text-right">Petani</th>
                            <th class="px-5 py-3 text-right">Lahan</th>
                            <th class="px-5 py-3 text-right">Total Pasokan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($warehouseSummary as $wh)
                            <tr class="transition hover:bg-stone-50/80">
                                <td class="whitespace-nowrap px-5 py-3 font-mono text-xs text-stone-500">{{ $wh->code }}</td>
                                <td class="px-5 py-3 font-semibold text-stone-900">{{ $wh->name }}</td>
                                <td class="px-5 py-3 text-stone-600"><x-relation-label :model="$wh->district" /></td>
                                <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-stone-700">{{ $wh->farmers_count }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-stone-700">{{ $wh->fields_count }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-right font-semibold tabular-nums text-emerald-800">{{ number_format((float) ($wh->harvests_sum_weight_kg ?? 0), 2, ',', '.') }} kg</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Ringkasan Pasokan & Aktivitas Terbaru --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            {{-- Pasokan per Tahap Petik Daun --}}
            @php
                $stages = ['kaki' => 'Daun Kaki', 'tengah' => 'Daun Tengah', 'pucuk' => 'Daun Pucuk'];
                $totalStageWeight = array_sum(array_map('floatval', $supplyByStage));
                $maxStage = max(1, (float) ($supplyByStage ? max($supplyByStage) : 0));
            @endphp
            <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-xs">
                <div class="mb-4 flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-stone-900 sm:text-base">Pasokan per Tahap Petik Daun</h2>
                        <p class="text-xs text-stone-500">Distribusi bobot panen berdasarkan posisi petik daun</p>
                    </div>
                    <span class="rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-semibold tabular-nums text-emerald-800">
                        Total: {{ number_format($totalStageWeight, 2, ',', '.') }} kg
                    </span>
                </div>
                <div class="space-y-4">
                    @foreach ($stages as $key => $label)
                        @php
                            $total = (float) ($supplyByStage[$key] ?? 0);
                            $pct = $totalStageWeight > 0 ? ($total / $totalStageWeight * 100) : 0;
                        @endphp
                        <div>
                            <div class="mb-1.5 flex items-baseline justify-between gap-2 text-sm">
                                <span class="font-medium text-stone-700">{{ $label }}</span>
                                <span class="tabular-nums text-xs text-stone-500">
                                    <strong class="text-sm font-bold text-emerald-800">{{ number_format($total, 2, ',', '.') }} kg</strong>
                                    ({{ number_format($pct, 1, ',', '.') }}%)
                                </span>
                            </div>
                            <div class="h-2.5 overflow-hidden rounded-full bg-stone-100">
                                <div class="h-full rounded-full bg-emerald-700 transition-all" style="width: {{ $total > 0 ? max(4, $total / $maxStage * 100) : 0 }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Pasokan per Kecamatan & Varietas/Grade --}}
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div class="flex h-full flex-col rounded-2xl border border-stone-200 bg-white p-5 shadow-xs">
                    <div class="mb-3">
                        <h2 class="text-sm font-bold text-stone-900 sm:text-base">Pasokan per Kecamatan</h2>
                        <p class="text-xs text-stone-500">Kontribusi wilayah sentra tembakau</p>
                    </div>
                    @if ($supplyByDistrict->isNotEmpty())
                        @php $maxDistrict = max(1, (float) $supplyByDistrict->max('total')); @endphp
                        <ul class="space-y-3 text-sm">
                            @foreach ($supplyByDistrict as $row)
                                @php $districtVal = (float) $row->total; @endphp
                                <li>
                                    <div class="mb-1 flex items-center justify-between gap-3">
                                        <span class="truncate text-stone-700">{{ $row->district_name }}</span>
                                        <span class="shrink-0 font-semibold tabular-nums text-stone-900">{{ number_format($districtVal, 2, ',', '.') }} kg</span>
                                    </div>
                                    <div class="h-1.5 overflow-hidden rounded-full bg-stone-100">
                                        <div class="h-full rounded-full bg-emerald-600/85" style="width: {{ $districtVal > 0 ? max(5, $districtVal / $maxDistrict * 100) : 0 }}%"></div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="flex flex-1 items-center justify-center rounded-xl bg-stone-50 px-4 py-8 text-center text-xs text-stone-400">
                            Belum ada data pasokan kecamatan.
                        </div>
                    @endif
                </div>

                <div class="flex h-full flex-col rounded-2xl border border-stone-200 bg-white p-5 shadow-xs">
                    <div class="mb-3">
                        <h2 class="text-sm font-bold text-stone-900 sm:text-base">Pasokan per Varietas &amp; Grade</h2>
                        <p class="text-xs text-stone-500">Sebaran varietas tanam dan mutu grade</p>
                    </div>
                    @if ($supplyByVariety->isNotEmpty())
                        @php $maxVariety = max(1, (float) $supplyByVariety->max('total')); @endphp
                        <ul class="mb-4 space-y-3 text-sm">
                            @foreach ($supplyByVariety as $row)
                                @php $varietyVal = (float) $row->total; @endphp
                                <li>
                                    <div class="mb-1 flex items-center justify-between gap-3">
                                        <span class="truncate text-stone-700">{{ $row->variety_name }}</span>
                                        <span class="shrink-0 font-semibold tabular-nums text-stone-900">{{ number_format($varietyVal, 2, ',', '.') }} kg</span>
                                    </div>
                                    <div class="h-1.5 overflow-hidden rounded-full bg-stone-100">
                                        <div class="h-full rounded-full bg-amber-500/85" style="width: {{ $varietyVal > 0 ? max(5, $varietyVal / $maxVariety * 100) : 0 }}%"></div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="flex flex-1 items-center justify-center rounded-xl bg-stone-50 px-4 py-6 text-center text-xs text-stone-400">
                            Belum ada data varietas.
                        </div>
                    @endif
                    <div class="mt-auto grid grid-cols-3 gap-2 border-t border-stone-100 pt-3.5 text-center text-xs">
                        @foreach (['A' => 'bg-emerald-50 text-emerald-800 border-emerald-200', 'B' => 'bg-amber-50 text-amber-800 border-amber-200', 'C' => 'bg-stone-100 text-stone-700 border-stone-200'] as $grade => $badge)
                            <div class="rounded-xl border px-2 py-2 {{ $badge }}">
                                <span class="block text-[10px] font-semibold uppercase opacity-80">Grade {{ $grade }}</span>
                                <span class="mt-0.5 block font-bold tabular-nums">{{ number_format((float) ($supplyByGrade[$grade] ?? 0), 1, ',', '.') }} kg</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- Kolom Kanan: Jadwal & Grading Terbaru --}}
        <div class="space-y-6">
            <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-xs">
                <div class="mb-3 flex items-center justify-between gap-2">
                    <h2 class="text-sm font-bold text-stone-900 sm:text-base">Jadwal Kebun Terdekat</h2>
                    <a href="{{ route('schedules.index') }}" class="shrink-0 text-xs font-semibold text-emerald-800 hover:underline">Lihat Semua</a>
                </div>
                @if ($upcomingSchedules->isNotEmpty())
                    <ul class="divide-y divide-stone-100 text-sm">
                        @foreach ($upcomingSchedules as $schedule)
                            @php $eff = $schedule->effectiveStatus(); @endphp
                            <li class="py-3 first:pt-1 last:pb-1">
                                <div class="flex items-start justify-between gap-2">
                                    <p class="min-w-0 truncate font-medium text-stone-800">{{ $schedule->stage_name }}</p>
                                    <span class="shrink-0"><x-status-badge :status="$eff" /></span>
                                </div>
                                <p class="mt-1 text-xs text-stone-500">
                                    <x-relation-label :model="$schedule->field" /> • Target {{ $schedule->planned_date?->translatedFormat('d M Y') ?? '—' }}
                                </p>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="rounded-xl bg-stone-50 px-4 py-6 text-center text-xs text-stone-400">
                        Belum ada jadwal aktif.
                    </div>
                @endif
            </div>

            <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-xs">
                <div class="mb-3 flex items-center justify-between gap-2">
                    <h2 class="text-sm font-bold text-stone-900 sm:text-base">Grading Terbaru</h2>
                    <a href="{{ route('inspections.index') }}" class="shrink-0 text-xs font-semibold text-emerald-800 hover:underline">Lihat Semua</a>
                </div>
                @if ($recentInspections->isNotEmpty())
                    <ul class="divide-y divide-stone-100 text-sm">
                        @foreach ($recentInspections as $inspection)
                            <li class="flex items-center justify-between gap-3 py-3 first:pt-1 last:pb-1">
                                <div class="min-w-0">
                                    <p class="truncate font-medium text-stone-800"><x-relation-label :model="$inspection->harvest?->field?->farmer" attribute="full_name" /></p>
                                    <p class="mt-0.5 text-xs text-stone-500 tabular-nums">
                                        {{ $inspection->inspected_at?->translatedFormat('d M H:i') ?? '—' }} •
                                        <span class="capitalize">{{ $inspection->leaf_position }}</span> ({{ number_format((float) $inspection->weight_kg, 1, ',', '.') }} kg)
                                    </p>
                                </div>
                                <span class="shrink-0 rounded-full border px-2.5 py-0.5 text-xs font-bold
                                    {{ ['A' => 'bg-emerald-50 text-emerald-800 border-emerald-200', 'B' => 'bg-amber-50 text-amber-800 border-amber-200', 'C' => 'bg-stone-100 text-stone-700 border-stone-200'][$inspection->grade] ?? 'bg-stone-100 text-stone-700 border-stone-200' }}">
                                    Grade {{ $inspection->grade ?? '-' }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="rounded-xl bg-stone-50 px-4 py-6 text-center text-xs text-stone-400">
                        Belum ada data inspeksi.
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Tabel Setoran Panen Terbaru --}}
    <div class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-xs">
        <div class="flex items-center justify-between border-b border-stone-200 px-5 py-4">
            <div>
                <h2 class="text-sm font-bold text-stone-900 sm:text-base">Setoran Panen Terbaru</h2>
                <p class="text-xs text-stone-500">5 transaksi setoran daun tembakau terakhir</p>
            </div>
            <a href="{{ route('harvests.index') }}" class="text-xs font-semibold text-emerald-800 hover:underline">Lihat semua</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 bg-stone-50 text-[11px] font-semibold tracking-wider text-stone-500 uppercase">
                    <tr>
                        <th class="px-5 py-3">No. Nota</th>
                        <th class="px-5 py-3">Petani</th>
                        <th class="px-5 py-3">Lahan</th>
                        <th class="px-5 py-3">Tanggal</th>
                        <th class="px-5 py-3">Petikan</th>
                        <th class="px-5 py-3 text-right">Bruto</th>
                        <th class="px-5 py-3 text-right">Sortasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($recentHarvests as $harvest)
                        <tr class="transition hover:bg-stone-50/80">
                            <td class="whitespace-nowrap px-5 py-3 font-mono text-xs">
                                @if (! $harvest->trashed())
                                    <a href="{{ route('harvests.show', $harvest) }}" class="font-semibold text-emerald-800 hover:underline">{{ $harvest->note_number }}</a>
                                @else
                                    <span>{{ $harvest->note_number }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 font-medium text-stone-900"><x-relation-label :model="$harvest->field?->farmer" attribute="full_name" /></td>
                            <td class="px-5 py-3 text-stone-600"><x-relation-label :model="$harvest->field" /></td>
                            <td class="whitespace-nowrap px-5 py-3 text-stone-600">{{ $harvest->harvest_date?->translatedFormat('d M Y') ?? '—' }}</td>
                            <td class="whitespace-nowrap px-5 py-3">
                                <span class="inline-flex rounded-full border border-stone-200 bg-stone-100 px-2.5 py-0.5 text-xs font-medium capitalize text-stone-700">
                                    {{ $harvest->leaf_stage }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-right font-semibold tabular-nums text-stone-900">{{ number_format((float) $harvest->weight_kg, 2, ',', '.') }} kg</td>
                            <td class="whitespace-nowrap px-5 py-3 text-right font-semibold tabular-nums text-emerald-800">{{ number_format($harvest->sortedWeight(), 2, ',', '.') }} kg</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-8 text-center text-xs text-stone-400">Belum ada data panen.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
