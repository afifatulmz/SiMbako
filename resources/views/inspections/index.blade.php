@extends('layouts.app')

@section('title', 'Inspeksi & Grading Mutu')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900">Riwayat Inspeksi &amp; Grading Mutu</h1>
            <p class="text-sm text-neutral-500">Daftar seluruh rincian hasil sortasi daun tembakau (Wrapper, Binder, Filler).</p>
        </div>
        @can('create', \App\Models\Inspection::class)
            <a href="{{ route('inspections.create') }}" class="rounded-xl bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">+ Input Grading Mutu</a>
        @endcan
    </div>

    <form method="GET" class="flex flex-wrap gap-3 rounded-2xl border border-neutral-200 bg-white p-4 shadow-xs">
        <select name="grade" class="rounded-xl border border-neutral-300 px-3 py-2 text-sm">
            <option value="">Semua Grade</option>
            @foreach (['A', 'B', 'C'] as $g)
                <option value="{{ $g }}" @selected(request('grade') === $g)>Grade {{ $g }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-xl bg-neutral-900 px-4 py-2 text-sm font-semibold text-white">Filter</button>
    </form>

    <div class="overflow-x-auto rounded-2xl border border-neutral-200 bg-white shadow-xs">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-neutral-200 bg-neutral-50 text-xs text-neutral-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Nota Panen</th>
                    <th class="px-4 py-3">Petani</th>
                    <th class="px-4 py-3">Kondisi / Daun</th>
                    <th class="px-4 py-3">Grade</th>
                    <th class="px-4 py-3 text-right">Bobot</th>
                    <th class="px-4 py-3 text-right">Kadar Air / Keutuhan</th>
                    <th class="px-4 py-3">Pemeriksa</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($inspections as $inspection)
                    <tr class="border-b border-neutral-100 last:border-0">
                        <td class="px-4 py-3 font-mono text-xs">
                            @if ($inspection->harvest && ! $inspection->harvest->trashed())
                                <a href="{{ route('harvests.show', $inspection->harvest) }}" class="font-semibold text-emerald-700 hover:underline">
                                    {{ $inspection->harvest->note_number }}
                                </a>
                            @else
                                <x-relation-label :model="$inspection->harvest" attribute="note_number" />
                            @endif
                        </td>
                        <td class="px-4 py-3"><x-relation-label :model="$inspection->harvest?->field?->farmer" attribute="full_name" /></td>
                        <td class="px-4 py-3 capitalize">{{ $inspection->tobacco_condition }} • {{ $inspection->leaf_position }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-bold
                                {{ ['A' => 'bg-emerald-100 text-emerald-800', 'B' => 'bg-sky-100 text-sky-800', 'C' => 'bg-amber-100 text-amber-800'][$inspection->grade] ?? 'bg-neutral-100 text-neutral-700' }}">
                                Grade {{ $inspection->grade }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right font-semibold">{{ number_format((float) $inspection->weight_kg, 2, ',', '.') }} kg</td>
                        <td class="px-4 py-3 text-right text-xs">{{ $inspection->moisture_pct ?? '-' }}% / {{ $inspection->leaf_integrity ?? '-' }}%</td>
                        <td class="px-4 py-3 text-xs">
                            @if ($inspection->inspector)
                                <x-relation-label :model="$inspection->inspector" />
                            @else
                                <x-relation-label :model="$inspection->officer?->user" />
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-6 text-center text-neutral-400">Belum ada data inspeksi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $inspections->links() }}
</div>
@endsection
