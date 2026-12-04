@extends('layouts.app')

@section('title', 'Catat Setoran Panen')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-neutral-900">Catat Setoran Petik Panen</h1>
        <p class="text-sm text-neutral-500">Nomor nota (NT-YYYYMM-XXXX) akan dibuat otomatis oleh sistem.</p>
    </div>

    <form method="POST" action="{{ route('harvests.store') }}" class="space-y-4 rounded-2xl border border-neutral-200 bg-white p-6 shadow-xs">
        @csrf

        <div>
            <label class="block text-xs font-medium text-neutral-700">Lahan Terverifikasi</label>
            <select name="field_id" required class="mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm">
                <option value="">-- Pilih Lahan --</option>
                @foreach ($fields as $field)
                    <option value="{{ $field->id }}" @selected(old('field_id', request('field_id')) == $field->id)>
                        {{ $field->name }} — {{ $field->farmer?->full_name }} ({{ $field->variety?->code ?? '-' }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label class="block text-xs font-medium text-neutral-700">Musim Tanam</label>
                <select name="season_id" class="mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm">
                    <option value="">-- Ikuti Musim Lahan --</option>
                    @foreach ($seasons as $season)
                        <option value="{{ $season->id }}" @selected(old('season_id', $seasons->firstWhere('is_active', true)?->id) == $season->id)>
                            {{ $season->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-neutral-700">Tanggal Setor</label>
                <input type="date" name="harvest_date" value="{{ old('harvest_date', $harvest->harvest_date?->toDateString()) }}" required
                       class="mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label class="block text-xs font-medium text-neutral-700">Tahap Petik Daun</label>
                <select name="leaf_stage" required class="mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm">
                    <option value="kaki" @selected(old('leaf_stage') === 'kaki')>Daun Kaki</option>
                    <option value="tengah" @selected(old('leaf_stage') === 'tengah')>Daun Tengah</option>
                    <option value="pucuk" @selected(old('leaf_stage') === 'pucuk')>Daun Pucuk</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-neutral-700">Bobot Bruto Setor (kg)</label>
                <input type="number" step="0.01" min="0.1" name="weight_kg" value="{{ old('weight_kg') }}" required
                       class="mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div>
            <label class="block text-xs font-medium text-neutral-700">Catatan</label>
            <textarea name="notes" rows="3" class="mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm">{{ old('notes') }}</textarea>
        </div>

        <div class="flex justify-end gap-3 pt-2">
            <a href="{{ route('harvests.index') }}" class="rounded-xl border border-neutral-300 px-4 py-2 text-sm font-medium text-neutral-700">Batal</a>
            <button type="submit" class="rounded-xl bg-emerald-700 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Simpan Setoran</button>
        </div>
    </form>
</div>
@endsection
