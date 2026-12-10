@extends('layouts.app')

@section('title', 'Setoran Panen')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-stone-200 bg-white p-5 shadow-xs">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-stone-900 sm:text-2xl">Setoran Petik Panen</h1>
            <p class="mt-0.5 text-xs text-stone-500">Bobot bruto masuk gudang dan hasil sortasi grading.</p>
        </div>
        @can('create', \App\Models\Harvest::class)
            <a href="{{ route('harvests.create') }}" class="rounded-xl bg-amber-600 px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-amber-700 sm:text-sm">+ Catat Setoran Panen</a>
        @endcan
    </div>

    {{-- Strip Ringkasan --}}
    @php
        $pageBruto = (float) $harvests->getCollection()->sum('weight_kg');
        $pageSortasi = (float) $harvests->getCollection()->sum(fn ($h) => $h->sortedWeight());
    @endphp
    <div class="grid grid-cols-3 gap-3">
        <div class="rounded-2xl border border-stone-200 bg-white px-4 py-3 shadow-xs">
            <p class="text-[11px] font-semibold text-stone-500">Total Nota</p>
            <p class="mt-1 text-xl font-bold tabular-nums text-stone-900">{{ number_format($harvests->total()) }}</p>
        </div>
        <div class="rounded-2xl border border-stone-200 bg-white px-4 py-3 shadow-xs">
            <p class="text-[11px] font-semibold text-stone-500">Bruto (Halaman Ini)</p>
            <p class="mt-1 text-xl font-bold tabular-nums text-stone-900">{{ number_format($pageBruto, 1, ',', '.') }} kg</p>
        </div>
        <div class="rounded-2xl border border-stone-200 bg-white px-4 py-3 shadow-xs">
            <p class="text-[11px] font-semibold text-stone-500">Sortasi (Halaman Ini)</p>
            <p class="mt-1 text-xl font-bold tabular-nums text-emerald-800">{{ number_format($pageSortasi, 1, ',', '.') }} kg</p>
        </div>
    </div>

    <form method="GET" class="flex flex-wrap items-center gap-3 rounded-2xl border border-stone-200 bg-white p-3.5 shadow-xs">
        <select name="season_id" class="rounded-xl border border-stone-300 bg-stone-50/50 px-3 py-2 text-sm text-stone-800 focus:border-emerald-600 focus:bg-white focus:outline-none">
            <option value="">Semua Musim</option>
            @foreach ($seasons as $season)
                <option value="{{ $season->id }}" @selected(request('season_id') == $season->id)>{{ $season->name }}</option>
            @endforeach
        </select>
        <select name="leaf_stage" class="rounded-xl border border-stone-300 bg-stone-50/50 px-3 py-2 text-sm text-stone-800 focus:border-emerald-600 focus:bg-white focus:outline-none">
            <option value="">Semua Tahap Petik</option>
            @foreach (['kaki', 'tengah', 'pucuk'] as $st)
                <option value="{{ $st }}" @selected(request('leaf_stage') === $st)>Daun {{ ucfirst($st) }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-xl bg-stone-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-stone-800">Filter</button>
    </form>

    <div class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 bg-stone-50 text-[11px] font-semibold tracking-wider text-stone-500 uppercase">
                    <tr>
                        <th class="px-5 py-3">No. Nota</th>
                        <th class="px-5 py-3">Tanggal</th>
                        <th class="px-5 py-3">Petani &amp; Lahan</th>
                        <th class="px-5 py-3">Petikan</th>
                        <th class="px-5 py-3 text-right">Bruto</th>
                        <th class="px-5 py-3 text-right">Sortasi</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($harvests as $harvest)
                        <tr class="transition hover:bg-stone-50/80">
                            <td class="whitespace-nowrap px-5 py-3 font-mono text-xs">
                                <a href="{{ route('harvests.show', $harvest) }}" class="font-semibold text-emerald-800 hover:underline">{{ $harvest->note_number }}</a>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-stone-600">{{ $harvest->harvest_date?->translatedFormat('d M Y') ?? '—' }}</td>
                            <td class="px-5 py-3">
                                <p class="font-semibold text-stone-900"><x-relation-label :model="$harvest->field?->farmer" attribute="full_name" /></p>
                                <p class="text-xs text-stone-400"><x-relation-label :model="$harvest->field" /> • <x-relation-label :model="$harvest->field?->variety" attribute="code" fallback="-" /></p>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3">
                                <span class="inline-flex rounded-full border border-stone-200 bg-stone-100 px-2.5 py-0.5 text-xs font-medium capitalize text-stone-700">
                                    {{ $harvest->leaf_stage }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-right font-semibold tabular-nums text-stone-900">{{ number_format((float) $harvest->weight_kg, 2, ',', '.') }} kg</td>
                            <td class="whitespace-nowrap px-5 py-3 text-right font-semibold tabular-nums text-emerald-800">{{ number_format($harvest->sortedWeight(), 2, ',', '.') }} kg</td>
                            <td class="whitespace-nowrap px-5 py-3 text-right">
                                <div class="inline-flex items-center gap-2 text-xs">
                                    <a href="{{ route('harvests.show', $harvest) }}" class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 font-semibold text-emerald-800 hover:bg-emerald-100">Detail</a>
                                    <a href="{{ route('harvests.pdf', $harvest) }}" target="_blank" class="rounded-lg border border-stone-200 bg-stone-50 px-2.5 py-1 font-semibold text-stone-700 hover:bg-stone-100">PDF</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-8 text-center text-xs text-stone-400">Belum ada setoran panen.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $harvests->links() }}
</div>
@endsection
