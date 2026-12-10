@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="space-y-6">
    {{-- Header & Aksi Cepat --}}
    <div class="flex flex-col gap-4 rounded-2xl border border-stone-200/90 bg-linear-to-r from-emerald-50/70 via-white to-amber-50/50 p-5 shadow-xs sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap items-center gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-xl font-bold tracking-tight text-stone-900 sm:text-2xl">Dashboard Kemitraan</h1>
                    @if ($activeSeason)
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                            {{ $activeSeason->name }}
                        </span>
                    @endif
                </div>
                <p class="mt-0.5 text-xs text-stone-500">{{ now()->translatedFormat('F Y') }}</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @php $authUser = auth()->user(); @endphp
            @if ($authUser?->isRole('petugas_lapangan'))
                <a href="{{ route('farmers.create') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-800 px-3.5 py-2 text-xs font-semibold text-white shadow-xs transition hover:-translate-y-0.5 hover:bg-emerald-700">
                    <span>+ Daftarkan Petani</span>
                </a>
                <a href="{{ route('fields.create') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-800/30 bg-white px-3.5 py-2 text-xs font-semibold text-emerald-900 shadow-2xs transition hover:-translate-y-0.5 hover:bg-emerald-50">
                    <span>+ Ajukan Lahan Baru</span>
                </a>
                <a href="{{ route('schedules.index') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-amber-600 px-3.5 py-2 text-xs font-semibold text-white shadow-xs transition hover:-translate-y-0.5 hover:bg-amber-700">
                    <span>Update Jadwal Tanam</span>
                </a>
            @elseif ($authUser?->isRole('admin_gudang'))
                @php
                    $pendingSubmissions = (int) ($stats['pendingFields'] ?? 0) + (int) ($stats['pendingFarmers'] ?? 0);
                    $verifyTargetRoute = ((int) ($stats['pendingFields'] ?? 0) === 0 && (int) ($stats['pendingFarmers'] ?? 0) > 0)
                        ? route('farmers.index', ['status' => 'menunggu_verifikasi'])
                        : route('fields.index', ['status' => 'menunggu_verifikasi']);
                @endphp
                <a href="{{ $verifyTargetRoute }}" class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-800 px-3.5 py-2 text-xs font-semibold text-white shadow-xs transition hover:-translate-y-0.5 hover:bg-emerald-700">
                    <span>Verifikasi Pengajuan</span>
                    @if ($pendingSubmissions > 0)
                        <span class="rounded-full bg-amber-400 px-1.5 py-0.5 text-[10px] font-bold text-stone-900 tabular-nums">{{ $pendingSubmissions }}</span>
                    @endif
                </a>
                <a href="{{ route('harvests.create') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-amber-600 px-3.5 py-2 text-xs font-semibold text-white shadow-xs transition hover:-translate-y-0.5 hover:bg-amber-700">
                    <span>+ Setoran Panen</span>
                </a>
                <a href="{{ route('inspections.create') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-800/30 bg-white px-3.5 py-2 text-xs font-semibold text-emerald-900 shadow-2xs transition hover:-translate-y-0.5 hover:bg-emerald-50">
                    <span>+ Grading Mutu</span>
                </a>
            @elseif ($authUser?->isRole('admin_operator'))
                <a href="{{ route('warehouses.index') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-800 px-3.5 py-2 text-xs font-semibold text-white shadow-xs transition hover:-translate-y-0.5 hover:bg-emerald-700">
                    <span>Master Gudang</span>
                </a>
                <a href="{{ route('seasons.index') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-800/30 bg-white px-3.5 py-2 text-xs font-semibold text-emerald-900 shadow-2xs transition hover:-translate-y-0.5 hover:bg-emerald-50">
                    <span>Musim Tanam</span>
                </a>
                <a href="{{ route('users.index') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-amber-600 px-3.5 py-2 text-xs font-semibold text-white shadow-xs transition hover:-translate-y-0.5 hover:bg-amber-700">
                    <span>Manajemen Akun Admin Gudang</span>
                </a>
            @endif
        </div>
    </div>

    {{-- Kartu Statistik Utama --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
        @php
            $thirdCard = $authUser?->isRole('admin_operator')
                ? ['Gudang Mitra Aktif', number_format($stats['activeWarehouses'] ?? 0), 'Lintas kecamatan', 'text-emerald-800', 'bg-emerald-50 text-emerald-700 ring-emerald-200/70', 'border-t-emerald-600', 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5']
                : ['Perlu Verifikasi', number_format($stats['pendingFields']), 'Menunggu cek', 'text-amber-700', 'bg-amber-50 text-amber-700 ring-amber-200/70', 'border-t-amber-500', 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'];

            $fifthCard = $authUser?->isRole('admin_operator')
                ? ['Jadwal Terlambat', number_format($stats['overdueSchedules']), 'Pantauan lintas gudang', 'text-amber-700', 'bg-amber-50 text-amber-700 ring-amber-200/70', 'border-t-amber-500', 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z']
                : ['Jadwal Terlambat', number_format($stats['overdueSchedules']), 'Butuh realisasi', 'text-rose-700', 'bg-rose-50 text-rose-700 ring-rose-200/70', 'border-t-rose-500', 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z'];

            $cards = [
                ['Petani Aktif', number_format($stats['farmers']), 'Terverifikasi', 'text-emerald-800', 'bg-emerald-50 text-emerald-700 ring-emerald-200/70', 'border-t-emerald-600', 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
                ['Lahan Disetujui', number_format($stats['fields']), 'Aktif tanam', 'text-emerald-800', 'bg-emerald-50 text-emerald-700 ring-emerald-200/70', 'border-t-teal-600', 'M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7'],
                $thirdCard,
                ['Panen Bulan Ini', number_format($stats['harvestWeight'], 0, ',', '.').' kg', 'Bruto masuk', 'text-stone-900', 'bg-stone-100 text-stone-700 ring-stone-200/70', 'border-t-stone-500', 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2'],
                $fifthCard,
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
                <div class="mt-3 flex items-baseline justify-between gap-2">
                    <p class="text-2xl font-bold tracking-tight tabular-nums {{ $tone }}">{{ $value }}</p>
                    <span class="text-[11px] font-medium text-stone-400">{{ $hint }}</span>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Rekapitulasi Lintas Gudang (Khusus Admin Operator) --}}
    @if ($warehouseSummary->isNotEmpty())
        <div class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-xs">
            <div class="flex items-center justify-between border-b border-stone-200 px-5 py-3.5">
                <h2 class="text-sm font-bold text-stone-900 sm:text-base">Rekapitulasi Lintas Gudang</h2>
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
                            <th class="px-5 py-3 text-right">Pasokan</th>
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

    {{-- Grafik Visual & Aktivitas Terbaru --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            {{-- Grafik Bar Petik Daun & Donut Grade Mutu --}}
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                {{-- Bar Chart Vertikal: Tahap Petik Daun --}}
                @php
                    $stages = [
                        'kaki' => ['Daun Kaki', 'bg-emerald-700', 'text-emerald-800'],
                        'tengah' => ['Daun Tengah', 'bg-teal-600', 'text-teal-700'],
                        'pucuk' => ['Daun Pucuk', 'bg-amber-500', 'text-amber-700'],
                    ];
                    $totalStageWeight = array_sum(array_map('floatval', $supplyByStage));
                    $maxStage = max(1, (float) ($supplyByStage ? max($supplyByStage) : 0));
                @endphp
                <div class="flex flex-col justify-between rounded-2xl border border-stone-200 bg-white p-5 shadow-xs">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-sm font-bold text-stone-900 sm:text-base">Tahap Petik Daun</h2>
                        <span class="rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-semibold tabular-nums text-emerald-800">
                            {{ number_format($totalStageWeight, 1, ',', '.') }} kg
                        </span>
                    </div>

                    <div class="mt-5 grid grid-cols-3 items-end gap-4 pt-2">
                        @foreach ($stages as $key => [$label, $barColor, $textColor])
                            @php
                                $val = (float) ($supplyByStage[$key] ?? 0);
                                $pct = $totalStageWeight > 0 ? ($val / $totalStageWeight * 100) : 0;
                                $barHeight = $val > 0 ? max(14, round($val / $maxStage * 100)) : 6;
                            @endphp
                            <div class="flex flex-col items-center">
                                <span class="mb-1.5 text-[11px] font-bold tabular-nums {{ $textColor }}">{{ number_format($pct, 0) }}%</span>
                                <div class="flex h-32 w-full items-end justify-center rounded-xl bg-stone-50 p-1.5">
                                    <div class="w-full rounded-lg transition-all {{ $val > 0 ? $barColor : 'bg-stone-200' }}" style="height: {{ $barHeight }}%"></div>
                                </div>
                                <span class="mt-2 text-xs font-semibold text-stone-700">{{ str_replace('Daun ', '', $label) }}</span>
                                <span class="text-[11px] tabular-nums text-stone-400">{{ number_format($val, 0, ',', '.') }} kg</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Donut Chart SVG: Komposisi Grade Mutu --}}
                @php
                    $gradeA = (float) ($supplyByGrade['A'] ?? 0);
                    $gradeB = (float) ($supplyByGrade['B'] ?? 0);
                    $gradeC = (float) ($supplyByGrade['C'] ?? 0);
                    $totalGrade = $gradeA + $gradeB + $gradeC;
                    $circumference = 276.46; // 2 * pi * 44
                    $lenA = $totalGrade > 0 ? ($gradeA / $totalGrade * $circumference) : 0;
                    $lenB = $totalGrade > 0 ? ($gradeB / $totalGrade * $circumference) : 0;
                    $lenC = $totalGrade > 0 ? ($gradeC / $totalGrade * $circumference) : 0;
                    $gradeRows = [
                        ['A', 'Grade A', $gradeA, '#047857', 'bg-emerald-700', 'bg-emerald-50 text-emerald-800 border-emerald-200'],
                        ['B', 'Grade B', $gradeB, '#d97706', 'bg-amber-600', 'bg-amber-50 text-amber-800 border-amber-200'],
                        ['C', 'Grade C', $gradeC, '#78716c', 'bg-stone-500', 'bg-stone-100 text-stone-700 border-stone-200'],
                    ];
                @endphp
                <div class="flex flex-col justify-between rounded-2xl border border-stone-200 bg-white p-5 shadow-xs">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-sm font-bold text-stone-900 sm:text-base">Komposisi Mutu Grade</h2>
                        <span class="rounded-lg bg-amber-50 px-2.5 py-1 text-xs font-semibold tabular-nums text-amber-800">
                            {{ number_format($totalGrade, 1, ',', '.') }} kg
                        </span>
                    </div>

                    <div class="mt-4 flex items-center gap-5">
                        <div class="relative h-32 w-32 shrink-0">
                            <svg viewBox="0 0 112 112" class="h-full w-full -rotate-90">
                                <circle cx="56" cy="56" r="44" fill="none" stroke="#f5f5f4" stroke-width="14" />
                                @if ($totalGrade > 0)
                                    @if ($lenA > 0)
                                        <circle cx="56" cy="56" r="44" fill="none" stroke="#047857" stroke-width="14"
                                                stroke-dasharray="{{ number_format($lenA, 2, '.', '') }} {{ number_format($circumference, 2, '.', '') }}"
                                                stroke-dashoffset="0" />
                                    @endif
                                    @if ($lenB > 0)
                                        <circle cx="56" cy="56" r="44" fill="none" stroke="#d97706" stroke-width="14"
                                                stroke-dasharray="{{ number_format($lenB, 2, '.', '') }} {{ number_format($circumference, 2, '.', '') }}"
                                                stroke-dashoffset="{{ number_format(-$lenA, 2, '.', '') }}" />
                                    @endif
                                    @if ($lenC > 0)
                                        <circle cx="56" cy="56" r="44" fill="none" stroke="#78716c" stroke-width="14"
                                                stroke-dasharray="{{ number_format($lenC, 2, '.', '') }} {{ number_format($circumference, 2, '.', '') }}"
                                                stroke-dashoffset="{{ number_format(-($lenA + $lenB), 2, '.', '') }}" />
                                    @endif
                                @endif
                            </svg>
                            <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                                <span class="text-[10px] font-semibold text-stone-400 uppercase">Sortasi</span>
                                <span class="text-sm font-bold tabular-nums text-stone-900">{{ number_format($totalGrade, 0, ',', '.') }}</span>
                                <span class="text-[10px] text-stone-400">kg</span>
                            </div>
                        </div>

                        <div class="min-w-0 flex-1 space-y-2">
                            @foreach ($gradeRows as [$code, $name, $val, $hex, $dotClass, $pillClass])
                                @php $gPct = $totalGrade > 0 ? ($val / $totalGrade * 100) : 0; @endphp
                                <div class="flex items-center justify-between gap-2 rounded-xl border px-2.5 py-1.5 text-xs {{ $pillClass }}">
                                    <span class="flex items-center gap-1.5 font-semibold">
                                        <span class="h-2 w-2 rounded-full {{ $dotClass }}"></span>
                                        {{ $name }}
                                    </span>
                                    <span class="font-bold tabular-nums">{{ number_format($gPct, 0) }}%</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            {{-- Bar Chart Horizontal: Kecamatan & Varietas --}}
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div class="flex h-full flex-col rounded-2xl border border-stone-200 bg-white p-5 shadow-xs">
                    <div class="mb-4 flex items-center justify-between gap-2">
                        <h2 class="text-sm font-bold text-stone-900 sm:text-base">Pasokan per Kecamatan</h2>
                        <span class="text-[11px] font-medium text-stone-400">kg bruto</span>
                    </div>
                    @if ($supplyByDistrict->isNotEmpty())
                        @php $maxDistrict = max(1, (float) $supplyByDistrict->max('total')); @endphp
                        <ul class="space-y-3 text-sm">
                            @foreach ($supplyByDistrict as $row)
                                @php $districtVal = (float) $row->total; @endphp
                                <li>
                                    <div class="mb-1 flex items-center justify-between gap-3">
                                        <span class="flex min-w-0 items-center gap-2 text-stone-700">
                                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-md bg-emerald-50 text-[10px] font-bold text-emerald-800">{{ $loop->iteration }}</span>
                                            <span class="truncate">{{ $row->district_name }}</span>
                                        </span>
                                        <span class="shrink-0 font-semibold tabular-nums text-stone-900">{{ number_format($districtVal, 1, ',', '.') }}</span>
                                    </div>
                                    <div class="h-2 overflow-hidden rounded-full bg-stone-100">
                                        <div class="h-full rounded-full bg-emerald-600" style="width: {{ $districtVal > 0 ? max(5, $districtVal / $maxDistrict * 100) : 0 }}%"></div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="flex flex-1 items-center justify-center rounded-xl bg-stone-50 px-4 py-8 text-center text-xs text-stone-400">
                            Belum ada data pasokan.
                        </div>
                    @endif
                </div>

                <div class="flex h-full flex-col rounded-2xl border border-stone-200 bg-white p-5 shadow-xs">
                    <div class="mb-4 flex items-center justify-between gap-2">
                        <h2 class="text-sm font-bold text-stone-900 sm:text-base">Pasokan per Varietas</h2>
                        <span class="text-[11px] font-medium text-stone-400">kg bruto</span>
                    </div>
                    @if ($supplyByVariety->isNotEmpty())
                        @php $maxVariety = max(1, (float) $supplyByVariety->max('total')); @endphp
                        <ul class="space-y-3 text-sm">
                            @foreach ($supplyByVariety as $row)
                                @php $varietyVal = (float) $row->total; @endphp
                                <li>
                                    <div class="mb-1 flex items-center justify-between gap-3">
                                        <span class="flex min-w-0 items-center gap-2 text-stone-700">
                                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-md bg-amber-50 text-[10px] font-bold text-amber-800">{{ $loop->iteration }}</span>
                                            <span class="truncate">{{ $row->variety_name }}</span>
                                        </span>
                                        <span class="shrink-0 font-semibold tabular-nums text-stone-900">{{ number_format($varietyVal, 1, ',', '.') }}</span>
                                    </div>
                                    <div class="h-2 overflow-hidden rounded-full bg-stone-100">
                                        <div class="h-full rounded-full bg-amber-500" style="width: {{ $varietyVal > 0 ? max(5, $varietyVal / $maxVariety * 100) : 0 }}%"></div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="flex flex-1 items-center justify-center rounded-xl bg-stone-50 px-4 py-8 text-center text-xs text-stone-400">
                            Belum ada data varietas.
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Kolom Kanan: Jadwal & Grading Terbaru --}}
        <div class="space-y-6">
            <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-xs">
                <div class="mb-3 flex items-center justify-between gap-2">
                    <h2 class="text-sm font-bold text-stone-900 sm:text-base">Jadwal Kebun</h2>
                    <a href="{{ route('schedules.index') }}" class="shrink-0 text-xs font-semibold text-emerald-800 hover:underline">Semua →</a>
                </div>
                @if ($upcomingSchedules->isNotEmpty())
                    <ul class="divide-y divide-stone-100 text-sm">
                        @foreach ($upcomingSchedules as $schedule)
                            @php $eff = $schedule->effectiveStatus(); @endphp
                            <li class="py-2.5 first:pt-1 last:pb-1">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="min-w-0 truncate font-medium text-stone-800">{{ $schedule->stage_name }}</p>
                                    <span class="shrink-0"><x-status-badge :status="$eff" /></span>
                                </div>
                                <p class="mt-0.5 truncate text-xs text-stone-400">
                                    <x-relation-label :model="$schedule->field" /> • {{ $schedule->planned_date?->translatedFormat('d M Y') ?? '—' }}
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
                    <a href="{{ route('inspections.index') }}" class="shrink-0 text-xs font-semibold text-emerald-800 hover:underline">Semua →</a>
                </div>
                @if ($recentInspections->isNotEmpty())
                    <ul class="divide-y divide-stone-100 text-sm">
                        @foreach ($recentInspections as $inspection)
                            @php
                                $inspectorFarmerName = $inspection->harvest?->field?->farmer?->full_name ?? 'P';
                            @endphp
                            <li class="flex items-center justify-between gap-3 py-2.5 first:pt-1 last:pb-1">
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-xs font-bold text-emerald-800 ring-1 ring-emerald-200/70">
                                        {{ strtoupper(mb_substr($inspectorFarmerName, 0, 1)) }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate font-medium text-stone-800"><x-relation-label :model="$inspection->harvest?->field?->farmer" attribute="full_name" /></p>
                                        <p class="truncate text-[11px] text-stone-400 tabular-nums">
                                            <span class="capitalize">{{ $inspection->leaf_position }}</span> • {{ number_format((float) $inspection->weight_kg, 1, ',', '.') }} kg
                                        </p>
                                    </div>
                                </div>
                                <span class="shrink-0 rounded-full border px-2 py-0.5 text-[11px] font-bold
                                    {{ ['A' => 'bg-emerald-50 text-emerald-800 border-emerald-200', 'B' => 'bg-amber-50 text-amber-800 border-amber-200', 'C' => 'bg-stone-100 text-stone-700 border-stone-200'][$inspection->grade] ?? 'bg-stone-100 text-stone-700 border-stone-200' }}">
                                    {{ $inspection->grade ?? '-' }}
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
        <div class="flex items-center justify-between border-b border-stone-200 px-5 py-3.5">
            <h2 class="text-sm font-bold text-stone-900 sm:text-base">Setoran Panen Terbaru</h2>
            <a href="{{ route('harvests.index') }}" class="text-xs font-semibold text-emerald-800 hover:underline">Semua →</a>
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
                        @php $farmerInitial = strtoupper(mb_substr((string) ($harvest->field?->farmer?->full_name ?? 'P'), 0, 1)); @endphp
                        <tr class="transition hover:bg-stone-50/80">
                            <td class="whitespace-nowrap px-5 py-3 font-mono text-xs">
                                @if (! $harvest->trashed())
                                    <a href="{{ route('harvests.show', $harvest) }}" class="font-semibold text-emerald-800 hover:underline">{{ $harvest->note_number }}</a>
                                @else
                                    <span>{{ $harvest->note_number }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-2.5">
                                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-stone-100 text-[11px] font-bold text-stone-700">{{ $farmerInitial }}</span>
                                    <span class="font-medium text-stone-900"><x-relation-label :model="$harvest->field?->farmer" attribute="full_name" /></span>
                                </div>
                            </td>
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
