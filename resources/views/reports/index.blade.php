@extends('layouts.app')

@section('title', 'Laporan & Rekapitulasi')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-stone-200 bg-white p-5 shadow-xs">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-stone-900 sm:text-2xl">Laporan &amp; Rekapitulasi Pasokan</h1>
            <p class="mt-0.5 text-xs text-stone-500">Rekap pasokan per kecamatan dan musim dengan ekspor Excel serta Nota PDF.</p>
        </div>
        @if (auth()->user()->isRole('admin_operator', 'admin_gudang'))
            <a href="{{ route('reports.excel', ['season_id' => $seasonId, 'district_id' => $districtId, 'warehouse_id' => $warehouseId]) }}"
               class="rounded-xl bg-emerald-800 px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-emerald-700 sm:text-sm">
                Ekspor Laporan Excel (.xlsx)
            </a>
        @endif
    </div>

    <form method="GET" class="flex flex-wrap items-center gap-3 rounded-2xl border border-stone-200 bg-white p-3.5 shadow-xs">
        <select name="season_id" class="rounded-xl border border-stone-300 bg-stone-50/50 px-3 py-2 text-sm text-stone-800 focus:border-emerald-600 focus:bg-white focus:outline-none">
            <option value="">Semua Musim</option>
            @foreach ($seasons as $season)
                <option value="{{ $season->id }}" @selected($seasonId == $season->id)>{{ $season->name }}</option>
            @endforeach
        </select>
        <select name="district_id" class="rounded-xl border border-stone-300 bg-stone-50/50 px-3 py-2 text-sm text-stone-800 focus:border-emerald-600 focus:bg-white focus:outline-none">
            <option value="">Semua Kecamatan</option>
            @foreach ($districts as $district)
                <option value="{{ $district->id }}" @selected($districtId == $district->id)>{{ $district->name }}</option>
            @endforeach
        </select>
        @if ($warehouses->isNotEmpty())
            <select name="warehouse_id" class="rounded-xl border border-stone-300 bg-stone-50/50 px-3 py-2 text-sm text-stone-800 focus:border-emerald-600 focus:bg-white focus:outline-none">
                <option value="">Semua Gudang</option>
                @foreach ($warehouses as $wh)
                    <option value="{{ $wh->id }}" @selected($warehouseId == $wh->id)>{{ $wh->name }}</option>
                @endforeach
            </select>
        @endif
        <button type="submit" class="rounded-xl bg-stone-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-stone-800">Terapkan Filter</button>
    </form>

    <div class="grid gap-4 md:grid-cols-4">
        @forelse ($summaryByDistrict as $row)
            <div class="rounded-2xl border border-stone-200 border-t-2 border-t-emerald-600 bg-white p-4 shadow-xs">
                <p class="text-xs font-semibold text-stone-500">Kec. {{ $row->district_name }}</p>
                <p class="mt-1.5 text-2xl font-bold tabular-nums text-emerald-800">{{ number_format((float) $row->total_weight, 2, ',', '.') }} kg</p>
                <p class="mt-1 text-[11px] text-stone-400 tabular-nums">{{ $row->harvest_count }} nota setoran</p>
            </div>
        @empty
            <div class="rounded-2xl border border-stone-200 bg-white p-6 text-center text-xs text-stone-400 md:col-span-4">
                Belum ada pasokan sesuai filter.
            </div>
        @endforelse
    </div>

    <div class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 bg-stone-50 text-[11px] font-semibold tracking-wider text-stone-500 uppercase">
                    <tr>
                        <th class="px-5 py-3">No. Nota</th>
                        <th class="px-5 py-3">Tanggal</th>
                        <th class="px-5 py-3">Kecamatan</th>
                        <th class="px-5 py-3">Petani</th>
                        <th class="px-5 py-3">Varietas</th>
                        <th class="px-5 py-3 text-right">Bruto (kg)</th>
                        <th class="px-5 py-3 text-right">Sortasi (kg)</th>
                        <th class="px-5 py-3 text-right">Nota PDF</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($harvests as $harvest)
                        <tr class="transition hover:bg-stone-50/80">
                            <td class="whitespace-nowrap px-5 py-3 font-mono text-xs text-stone-700">{{ $harvest->note_number }}</td>
                            <td class="whitespace-nowrap px-5 py-3 text-stone-600">{{ $harvest->harvest_date?->translatedFormat('d M Y') ?? '—' }}</td>
                            <td class="px-5 py-3 text-stone-700"><x-relation-label :model="$harvest->field?->district" /></td>
                            <td class="px-5 py-3 font-medium text-stone-900"><x-relation-label :model="$harvest->field?->farmer" attribute="full_name" /></td>
                            <td class="px-5 py-3 font-mono text-xs text-stone-600"><x-relation-label :model="$harvest->field?->variety" attribute="code" /></td>
                            <td class="whitespace-nowrap px-5 py-3 text-right font-semibold tabular-nums text-stone-900">{{ number_format((float) $harvest->weight_kg, 2, ',', '.') }}</td>
                            <td class="whitespace-nowrap px-5 py-3 text-right font-semibold tabular-nums text-emerald-800">{{ number_format($harvest->sortedWeight(), 2, ',', '.') }}</td>
                            <td class="whitespace-nowrap px-5 py-3 text-right">
                                <a href="{{ route('harvests.pdf', $harvest) }}" target="_blank" class="rounded-lg border border-stone-200 bg-stone-50 px-2.5 py-1 text-xs font-semibold text-stone-700 hover:bg-stone-100">Unduh PDF</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-5 py-8 text-center text-xs text-stone-400">Belum ada data laporan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $harvests->links() }}
</div>
@endsection
