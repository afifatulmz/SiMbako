@extends('layouts.app')

@section('title', 'Inspeksi & Grading Mutu')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-stone-200 bg-white p-5 shadow-xs">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-stone-900 sm:text-2xl">Inspeksi &amp; Grading Mutu</h1>
            <p class="mt-0.5 text-xs text-stone-500">Hasil sortasi daun tembakau (Wrapper, Binder, Filler).</p>
        </div>
        @can('create', \App\Models\Inspection::class)
            <a href="{{ route('inspections.create') }}" class="rounded-xl bg-emerald-800 px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-emerald-700 sm:text-sm">+ Input Grading Mutu</a>
        @endcan
    </div>

    {{-- Strip Ringkasan --}}
    <div class="grid grid-cols-3 gap-3">
        <div class="rounded-2xl border border-stone-200 bg-white px-4 py-3 shadow-xs">
            <p class="text-[11px] font-semibold text-stone-500">Total Inspeksi</p>
            <p class="mt-1 text-xl font-bold tabular-nums text-stone-900">{{ number_format($inspections->total()) }}</p>
        </div>
        <div class="rounded-2xl border border-stone-200 bg-white px-4 py-3 shadow-xs">
            <p class="text-[11px] font-semibold text-stone-500">Grade A (Halaman Ini)</p>
            <p class="mt-1 text-xl font-bold tabular-nums text-emerald-800">{{ $inspections->getCollection()->where('grade', 'A')->count() }}</p>
        </div>
        <div class="rounded-2xl border border-stone-200 bg-white px-4 py-3 shadow-xs">
            <p class="text-[11px] font-semibold text-stone-500">Bobot (Halaman Ini)</p>
            <p class="mt-1 text-xl font-bold tabular-nums text-amber-700">{{ number_format((float) $inspections->getCollection()->sum('weight_kg'), 1, ',', '.') }} kg</p>
        </div>
    </div>

    <form method="GET" class="flex flex-wrap items-center gap-3 rounded-2xl border border-stone-200 bg-white p-3.5 shadow-xs">
        <select name="grade" class="rounded-xl border border-stone-300 bg-stone-50/50 px-3 py-2 text-sm text-stone-800 focus:border-emerald-600 focus:bg-white focus:outline-none">
            <option value="">Semua Grade</option>
            @foreach (['A', 'B', 'C'] as $g)
                <option value="{{ $g }}" @selected(request('grade') === $g)>Grade {{ $g }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-xl bg-stone-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-stone-800">Filter</button>
    </form>

    <div class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 bg-stone-50 text-[11px] font-semibold tracking-wider text-stone-500 uppercase">
                    <tr>
                        <th class="px-5 py-3">Nota Panen</th>
                        <th class="px-5 py-3">Petani</th>
                        <th class="px-5 py-3">Kondisi / Daun</th>
                        <th class="px-5 py-3">Grade</th>
                        <th class="px-5 py-3 text-right">Bobot</th>
                        <th class="px-5 py-3 text-right">Kadar Air / Keutuhan</th>
                        <th class="px-5 py-3">Pemeriksa</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($inspections as $inspection)
                        @php $inspFarmer = $inspection->harvest?->field?->farmer?->full_name ?? 'P'; @endphp
                        <tr class="transition hover:bg-stone-50/80">
                            <td class="whitespace-nowrap px-5 py-3 font-mono text-xs">
                                @if ($inspection->harvest && ! $inspection->harvest->trashed())
                                    <a href="{{ route('harvests.show', $inspection->harvest) }}" class="font-semibold text-emerald-800 hover:underline">
                                        {{ $inspection->harvest->note_number }}
                                    </a>
                                @else
                                    <x-relation-label :model="$inspection->harvest" attribute="note_number" />
                                @endif
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-2.5">
                                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-[11px] font-bold text-emerald-800">{{ strtoupper(mb_substr($inspFarmer, 0, 1)) }}</span>
                                    <span class="font-medium text-stone-900"><x-relation-label :model="$inspection->harvest?->field?->farmer" attribute="full_name" /></span>
                                </div>
                            </td>
                            <td class="px-5 py-3 capitalize text-stone-700">{{ $inspection->tobacco_condition }} • {{ $inspection->leaf_position }}</td>
                            <td class="whitespace-nowrap px-5 py-3">
                                <span class="rounded-full border px-2.5 py-0.5 text-xs font-bold
                                    {{ ['A' => 'border-emerald-200 bg-emerald-50 text-emerald-800', 'B' => 'border-amber-200 bg-amber-50 text-amber-800', 'C' => 'border-stone-200 bg-stone-100 text-stone-700'][$inspection->grade] ?? 'border-stone-200 bg-stone-100 text-stone-700' }}">
                                    Grade {{ $inspection->grade }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-right font-semibold tabular-nums text-stone-900">{{ number_format((float) $inspection->weight_kg, 2, ',', '.') }} kg</td>
                            <td class="whitespace-nowrap px-5 py-3 text-right text-xs tabular-nums text-stone-600">{{ $inspection->moisture_pct ?? '-' }}% / {{ $inspection->leaf_integrity ?? '-' }}%</td>
                            <td class="px-5 py-3 text-xs text-stone-600">
                                @if ($inspection->inspector)
                                    <x-relation-label :model="$inspection->inspector" />
                                @else
                                    <x-relation-label :model="$inspection->officer?->user" />
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-8 text-center text-xs text-stone-400">Belum ada data inspeksi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $inspections->links() }}
</div>
@endsection
