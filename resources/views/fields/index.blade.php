@extends('layouts.app')

@section('title', 'Lahan Tembakau')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900">Plot Lahan Tembakau</h1>
            <p class="text-sm text-neutral-500">Pemetaan lokasi GPS, varietas tanam, dan status verifikasi lahan mitra.</p>
        </div>
        @can('create', \App\Models\Field::class)
            <a href="{{ route('fields.create') }}" class="rounded-xl bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">+ Daftarkan Lahan</a>
        @endcan
    </div>

    <form method="GET" class="flex flex-wrap gap-3 rounded-2xl border border-neutral-200 bg-white p-4 shadow-xs">
        <select name="district_id" class="rounded-xl border border-neutral-300 px-3 py-2 text-sm">
            <option value="">Semua Kecamatan</option>
            @foreach ($districts as $district)
                <option value="{{ $district->id }}" @selected(request('district_id') == $district->id)>{{ $district->name }}</option>
            @endforeach
        </select>
        <select name="status" class="rounded-xl border border-neutral-300 px-3 py-2 text-sm">
            <option value="">Semua Status</option>
            @foreach (['menunggu_verifikasi', 'disetujui', 'ditolak'] as $st)
                <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-xl bg-neutral-900 px-4 py-2 text-sm font-semibold text-white">Filter</button>
    </form>

    <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
        @forelse ($fields as $field)
            <a href="{{ route('fields.show', $field) }}" class="flex flex-col justify-between rounded-2xl border border-neutral-200 bg-white p-5 shadow-xs transition hover:border-emerald-400">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <h2 class="font-bold text-neutral-900">{{ $field->name }}</h2>
                        <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-semibold
                            {{ $field->status === 'disetujui' ? 'bg-emerald-100 text-emerald-800' : ($field->status === 'ditolak' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800') }}">
                            {{ $field->status }}
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-neutral-600"><x-relation-label :model="$field->farmer" attribute="full_name" /></p>
                    <p class="text-xs text-neutral-500">Kec. <x-relation-label :model="$field->district" /> • <x-relation-label :model="$field->variety" attribute="code" /></p>
                </div>

                <div class="mt-4 flex items-center justify-between border-t border-neutral-100 pt-3 text-xs text-neutral-500">
                    <span>Luas: {{ $field->area_ha ? number_format((float) $field->area_ha, 2, ',', '.').' ha' : '—' }}</span>
                    <span>Tanam: {{ $field->planting_date?->translatedFormat('d M Y') ?? 'Belum diatur' }}</span>
                </div>
            </a>
        @empty
            <div class="rounded-2xl border border-neutral-200 bg-white p-8 text-center text-sm text-neutral-400 md:col-span-3">
                Belum ada data lahan tembakau.
            </div>
        @endforelse
    </div>
    {{ $fields->links() }}
</div>
@endsection
