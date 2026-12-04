@extends('layouts.app')

@section('title', $variety->exists ? 'Edit Varietas' : 'Tambah Varietas')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-neutral-900">{{ $variety->exists ? 'Edit Varietas' : 'Tambah Varietas Tembakau' }}</h1>
        <p class="text-sm text-neutral-500">Isi informasi karakteristik dan estimasi durasi tanam (hari).</p>
    </div>

    <form method="POST" action="{{ $variety->exists ? route('varieties.update', $variety) : route('varieties.store') }}"
          class="space-y-4 rounded-2xl border border-neutral-200 bg-white p-6 shadow-xs">
        @csrf
        @if ($variety->exists)
            @method('PUT')
        @endif

        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label class="block text-xs font-medium text-neutral-700">Kode Varietas</label>
                <input type="text" name="code" value="{{ old('code', $variety->code) }}" placeholder="BNO / VO / TBN" required
                       class="mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-neutral-700">Durasi Tanam (Hari)</label>
                <input type="number" name="duration_days" value="{{ old('duration_days', $variety->duration_days ?? 90) }}" min="30" max="365" required
                       class="mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div>
            <label class="block text-xs font-medium text-neutral-700">Nama Varietas</label>
            <input type="text" name="name" value="{{ old('name', $variety->name) }}" placeholder="Tembakau Besuki Na-Oogst" required
                   class="mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm">
        </div>

        <div>
            <label class="block text-xs font-medium text-neutral-700">Karakteristik Daun</label>
            <textarea name="characteristics" rows="3" class="mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm">{{ old('characteristics', $variety->characteristics) }}</textarea>
        </div>

        <div>
            <label class="block text-xs font-medium text-neutral-700">Kondisi Tumbuh Ideal</label>
            <textarea name="ideal_conditions" rows="3" class="mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm">{{ old('ideal_conditions', $variety->ideal_conditions) }}</textarea>
        </div>

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $variety->is_active)) class="rounded border-neutral-300 text-emerald-700">
            <span>Varietas aktif digunakan</span>
        </label>

        <div class="flex justify-end gap-3 pt-2">
            <a href="{{ route('varieties.index') }}" class="rounded-xl border border-neutral-300 px-4 py-2 text-sm font-medium text-neutral-700">Batal</a>
            <button type="submit" class="rounded-xl bg-emerald-700 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Simpan</button>
        </div>
    </form>
</div>
@endsection
