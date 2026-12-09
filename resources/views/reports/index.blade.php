@extends('layouts.app')

@section('title', 'Laporan & Rekapitulasi')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900">Laporan &amp; Rekapitulasi Pasokan</h1>
            <p class="text-sm text-neutral-500">Rekapitulasi pasokan tembakau per kecamatan dan musim dengan ekspor Excel dan Nota PDF.</p>
        </div>
        @if (auth()->user()->isRole('admin_operator', 'admin_gudang'))
            <a href="{{ route('reports.excel', ['season_id' => $seasonId, 'district_id' => $districtId, 'warehouse_id' => $warehouseId]) }}"
               class="rounded-xl bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">
                Ekspor Laporan Excel (.xlsx)
            </a>
        @endif
    </div>

    <form method="GET" class="flex flex-wrap gap-3 rounded-2xl border border-neutral-200 bg-white p-4 shadow-xs">
        <select name="season_id" class="rounded-xl border border-neutral-300 px-3 py-2 text-sm">
            <option value="">Semua Musim</option>
            @foreach ($seasons as $season)
                <option value="{{ $season->id }}" @selected($seasonId == $season->id)>{{ $season->name }}</option>
            @endforeach
        </select>
        <select name="district_id" class="rounded-xl border border-neutral-300 px-3 py-2 text-sm">
            <option value="">Semua Kecamatan</option>
            @foreach ($districts as $district)
                <option value="{{ $district->id }}" @selected($districtId == $district->id)>{{ $district->name }}</option>
            @endforeach
        </select>
        @if ($warehouses->isNotEmpty())
            <select name="warehouse_id" class="rounded-xl border border-neutral-300 px-3 py-2 text-sm">
                <option value="">Semua Gudang</option>
                @foreach ($warehouses as $wh)
                    <option value="{{ $wh->id }}" @selected($warehouseId == $wh->id)>{{ $wh->name }}</option>
                @endforeach
            </select>
        @endif
        <button type="submit" class="rounded-xl bg-neutral-900 px-4 py-2 text-sm font-semibold text-white">Terapkan Filter</button>
    </form>

    <div class="grid gap-4 md:grid-cols-4">
        @forelse ($summaryByDistrict as $row)
            <div class="rounded-2xl border border-neutral-200 bg-white p-4 shadow-xs">
                <p class="text-xs text-neutral-500">Kec. {{ $row->district_name }}</p>
                <p class="mt-1 text-2xl font-bold text-emerald-700">{{ number_format((float) $row->total_weight, 2, ',', '.') }} kg</p>
                <p class="mt-1 text-xs text-neutral-400">{{ $row->harvest_count }} nota setoran</p>
            </div>
        @empty
            <div class="rounded-2xl border border-neutral-200 bg-white p-6 text-center text-sm text-neutral-400 md:col-span-4">
                Belum ada pasokan sesuai filter.
            </div>
        @endforelse
    </div>

    <div class="overflow-x-auto rounded-2xl border border-neutral-200 bg-white shadow-xs">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-neutral-200 bg-neutral-50 text-xs text-neutral-500 uppercase">
                <tr>
                    <th class="px-4 py-3">No. Nota</th>
                    <th class="px-4 py-3">Tanggal</th>
                    <th class="px-4 py-3">Kecamatan</th>
                    <th class="px-4 py-3">Petani</th>
                    <th class="px-4 py-3">Varietas</th>
                    <th class="px-4 py-3 text-right">Bruto (kg)</th>
                    <th class="px-4 py-3 text-right">Sortasi (kg)</th>
                    <th class="px-4 py-3 text-right">Nota PDF</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($harvests as $harvest)
                    <tr class="border-b border-neutral-100 last:border-0">
                        <td class="px-4 py-3 font-mono text-xs">{{ $harvest->note_number }}</td>
                        <td class="px-4 py-3">{{ $harvest->harvest_date?->translatedFormat('d M Y') ?? '—' }}</td>
                        <td class="px-4 py-3"><x-relation-label :model="$harvest->field?->district" /></td>
                        <td class="px-4 py-3"><x-relation-label :model="$harvest->field?->farmer" attribute="full_name" /></td>
                        <td class="px-4 py-3"><x-relation-label :model="$harvest->field?->variety" attribute="code" /></td>
                        <td class="px-4 py-3 text-right font-semibold">{{ number_format((float) $harvest->weight_kg, 2, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right">{{ number_format($harvest->sortedWeight(), 2, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('harvests.pdf', $harvest) }}" target="_blank" class="text-xs font-semibold text-sky-700 hover:underline">Unduh PDF</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-6 text-center text-neutral-400">Belum ada data laporan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $harvests->links() }}
</div>
@endsection
