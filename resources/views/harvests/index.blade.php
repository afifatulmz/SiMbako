@extends('layouts.app')

@section('title', 'Setoran Panen')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900">Setoran Petik Panen</h1>
            <p class="text-sm text-neutral-500">Pencatatan bobot bruto masuk gudang dan perbandingan hasil sortasi grading.</p>
        </div>
        @can('create', \App\Models\Harvest::class)
            <a href="{{ route('harvests.create') }}" class="rounded-xl bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">+ Catat Setoran Panen</a>
        @endcan
    </div>

    <form method="GET" class="flex flex-wrap gap-3 rounded-2xl border border-neutral-200 bg-white p-4 shadow-xs">
        <select name="season_id" class="rounded-xl border border-neutral-300 px-3 py-2 text-sm">
            <option value="">Semua Musim</option>
            @foreach ($seasons as $season)
                <option value="{{ $season->id }}" @selected(request('season_id') == $season->id)>{{ $season->name }}</option>
            @endforeach
        </select>
        <select name="leaf_stage" class="rounded-xl border border-neutral-300 px-3 py-2 text-sm">
            <option value="">Semua Tahap Petik</option>
            @foreach (['kaki', 'tengah', 'pucuk'] as $st)
                <option value="{{ $st }}" @selected(request('leaf_stage') === $st)>Daun {{ ucfirst($st) }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-xl bg-neutral-900 px-4 py-2 text-sm font-semibold text-white">Filter</button>
    </form>

    <div class="overflow-x-auto rounded-2xl border border-neutral-200 bg-white shadow-xs">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-neutral-200 bg-neutral-50 text-xs text-neutral-500 uppercase">
                <tr>
                    <th class="px-4 py-3">No. Nota</th>
                    <th class="px-4 py-3">Tanggal</th>
                    <th class="px-4 py-3">Petani &amp; Lahan</th>
                    <th class="px-4 py-3">Petikan</th>
                    <th class="px-4 py-3 text-right">Bruto Setor</th>
                    <th class="px-4 py-3 text-right">Bersih Sortasi</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($harvests as $harvest)
                    <tr class="border-b border-neutral-100 last:border-0">
                        <td class="px-4 py-3 font-mono text-xs">
                            <a href="{{ route('harvests.show', $harvest) }}" class="font-semibold text-emerald-700 hover:underline">{{ $harvest->note_number }}</a>
                        </td>
                        <td class="px-4 py-3">{{ $harvest->harvest_date?->translatedFormat('d M Y') ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <p class="font-medium"><x-relation-label :model="$harvest->field?->farmer" attribute="full_name" /></p>
                            <p class="text-xs text-neutral-500"><x-relation-label :model="$harvest->field" /> • <x-relation-label :model="$harvest->field?->variety" attribute="code" fallback="-" /></p>
                        </td>
                        <td class="px-4 py-3 capitalize">{{ $harvest->leaf_stage }}</td>
                        <td class="px-4 py-3 text-right font-semibold">{{ number_format((float) $harvest->weight_kg, 2, ',', '.') }} kg</td>
                        <td class="px-4 py-3 text-right">{{ number_format($harvest->sortedWeight(), 2, ',', '.') }} kg</td>
                        <td class="px-4 py-3 text-right">
                            <div class="inline-flex items-center gap-2 text-xs">
                                <a href="{{ route('harvests.show', $harvest) }}" class="font-semibold text-emerald-700 hover:underline">Detail</a>
                                <a href="{{ route('harvests.pdf', $harvest) }}" target="_blank" class="font-semibold text-sky-700 hover:underline">PDF</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-6 text-center text-neutral-400">Belum ada setoran panen.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $harvests->links() }}
</div>
@endsection
