@extends('layouts.app')

@section('title', $farmer->exists ? 'Edit Petani' : 'Daftarkan Petani Mitra')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-neutral-900">{{ $farmer->exists ? 'Edit Profil Petani' : 'Daftarkan Petani Mitra Baru' }}</h1>
        <p class="text-sm text-neutral-500">Petani tidak wajib memiliki akun login; isi email Google jika ingin akun otomatis tertaut saat login OAuth.</p>
    </div>

    <form method="POST" action="{{ $farmer->exists ? route('farmers.update', $farmer) : route('farmers.store') }}"
          class="space-y-4 rounded-2xl border border-neutral-200 bg-white p-6 shadow-xs">
        @csrf
        @if ($farmer->exists)
            @method('PUT')
        @endif

        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label class="block text-xs font-medium text-neutral-700">Nama Lengkap</label>
                <input type="text" name="full_name" value="{{ old('full_name', $farmer->full_name) }}" required
                       class="mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-neutral-700">Kecamatan</label>
                <select name="district_id" required class="mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm">
                    @foreach ($districts as $district)
                        <option value="{{ $district->id }}" @selected(old('district_id', $farmer->district_id) == $district->id)>{{ $district->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label class="block text-xs font-medium text-neutral-700">NIK (16 Digit — Disimpan Terenkripsi)</label>
                <input type="text" name="nik" maxlength="16" value="{{ old('nik') }}"
                       placeholder="{{ $farmer->exists && $farmer->masked_nik ? 'Saat ini: '.$farmer->masked_nik : '3509xxxxxxxxxxxx' }}"
                       class="mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-neutral-700">No. Telepon / WhatsApp</label>
                <input type="text" name="phone" value="{{ old('phone', $farmer->phone) }}"
                       class="mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div>
            <label class="block text-xs font-medium text-neutral-700">Email Google (Opsional — untuk auto-link OAuth petani)</label>
            <input type="email" name="email" value="{{ old('email', $farmer->email) }}" placeholder="petani@gmail.com"
                   class="mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm">
        </div>

        <div>
            <label class="block text-xs font-medium text-neutral-700">Alamat Lengkap</label>
            <textarea name="address" rows="3" class="mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm">{{ old('address', $farmer->address) }}</textarea>
        </div>

        <div class="flex justify-end gap-3 pt-2">
            <a href="{{ route('farmers.index') }}" class="rounded-xl border border-neutral-300 px-4 py-2 text-sm font-medium text-neutral-700">Batal</a>
            <button type="submit" class="rounded-xl bg-emerald-700 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Simpan</button>
        </div>
    </form>
</div>
@endsection
