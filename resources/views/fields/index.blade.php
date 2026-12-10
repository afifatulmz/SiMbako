@extends('layouts.app')

@section('title', 'Lahan Tembakau')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-stone-200 bg-white p-5 shadow-xs">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-stone-900 sm:text-2xl">Plot Lahan Tembakau</h1>
            <p class="mt-0.5 text-xs text-stone-500">Pemetaan koordinat GPS, varietas tanam, dan status verifikasi lahan.</p>
        </div>
        @can('create', \App\Models\Field::class)
            <a href="{{ route('fields.create') }}" class="rounded-xl bg-emerald-800 px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-emerald-700 sm:text-sm">+ Daftarkan Lahan</a>
        @endcan
    </div>

    {{-- Strip Ringkasan --}}
    <div class="grid grid-cols-3 gap-3">
        <div class="rounded-2xl border border-stone-200 bg-white px-4 py-3 shadow-xs">
            <p class="text-[11px] font-semibold text-stone-500">Total Lahan</p>
            <p class="mt-1 text-xl font-bold tabular-nums text-stone-900">{{ number_format($fields->total()) }}</p>
        </div>
        <div class="rounded-2xl border border-stone-200 bg-white px-4 py-3 shadow-xs">
            <p class="text-[11px] font-semibold text-stone-500">Disetujui</p>
            <p class="mt-1 text-xl font-bold tabular-nums text-emerald-800">{{ $fields->getCollection()->where('status', 'disetujui')->count() }}</p>
        </div>
        <div class="rounded-2xl border border-stone-200 bg-white px-4 py-3 shadow-xs">
            <p class="text-[11px] font-semibold text-stone-500">Luas (Halaman Ini)</p>
            <p class="mt-1 text-xl font-bold tabular-nums text-amber-700">{{ number_format((float) $fields->getCollection()->sum('area_ha'), 2, ',', '.') }} ha</p>
        </div>
    </div>

    <form method="GET" class="flex flex-wrap items-center gap-3 rounded-2xl border border-stone-200 bg-white p-3.5 shadow-xs">
        <select name="district_id" class="rounded-xl border border-stone-300 bg-stone-50/50 px-3 py-2 text-sm text-stone-800 focus:border-emerald-600 focus:bg-white focus:outline-none">
            <option value="">Semua Kecamatan</option>
            @foreach ($districts as $district)
                <option value="{{ $district->id }}" @selected(request('district_id') == $district->id)>{{ $district->name }}</option>
            @endforeach
        </select>
        <select name="status" class="rounded-xl border border-stone-300 bg-stone-50/50 px-3 py-2 text-sm text-stone-800 focus:border-emerald-600 focus:bg-white focus:outline-none">
            <option value="">Semua Status</option>
            @foreach (['menunggu_verifikasi', 'disetujui', 'ditolak'] as $st)
                <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-xl bg-stone-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-stone-800">Filter</button>
    </form>

    <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
        @forelse ($fields as $field)
            <a href="{{ route('fields.show', $field) }}" class="flex flex-col justify-between rounded-2xl border border-stone-200 border-t-2 {{ $field->status === 'disetujui' ? 'border-t-emerald-600' : ($field->status === 'ditolak' ? 'border-t-rose-500' : 'border-t-amber-500') }} bg-white p-5 shadow-xs transition hover:-translate-y-0.5 hover:border-emerald-400 hover:shadow-md">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <h2 class="font-bold text-stone-900">{{ $field->name }}</h2>
                        <span class="shrink-0 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold
                            {{ $field->status === 'disetujui' ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : ($field->status === 'ditolak' ? 'border-rose-200 bg-rose-50 text-rose-700' : 'border-amber-200 bg-amber-50 text-amber-800') }}">
                            {{ $field->status }}
                        </span>
                    </div>
                    <p class="mt-1.5 text-sm font-medium text-stone-700"><x-relation-label :model="$field->farmer" attribute="full_name" /></p>
                    <p class="mt-0.5 text-xs text-stone-500">Kec. <x-relation-label :model="$field->district" /> • <span class="font-mono font-semibold text-emerald-800"><x-relation-label :model="$field->variety" attribute="code" /></span></p>
                </div>

                <div class="mt-4 flex items-center justify-between border-t border-stone-100 pt-3 text-xs text-stone-500 tabular-nums">
                    <span>Luas: <strong class="text-stone-800">{{ $field->area_ha ? number_format((float) $field->area_ha, 2, ',', '.').' ha' : '—' }}</strong></span>
                    <span>{{ $field->planting_date?->translatedFormat('d M Y') ?? 'Belum tanam' }}</span>
                </div>
            </a>
        @empty
            <div class="rounded-2xl border border-stone-200 bg-white p-8 text-center text-xs text-stone-400 md:col-span-3">
                Belum ada data lahan tembakau.
            </div>
        @endforelse
    </div>
    {{ $fields->links() }}
</div>
@endsection
