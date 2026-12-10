@extends('layouts.app')

@section('title', 'Master Kecamatan')

@section('content')
<div class="space-y-6">
    <x-operator-master-tabs />
    <div>
        <h1 class="text-2xl font-bold text-neutral-900">Master Kecamatan Jember</h1>
        <p class="text-sm text-neutral-500">Kelola wilayah kecamatan sentra kemitraan tembakau.</p>
    </div>

    <form method="POST" action="{{ route('districts.store') }}" class="flex flex-wrap gap-3 rounded-2xl border border-neutral-200 bg-white p-4 shadow-xs">
        @csrf
        <input type="text" name="name" placeholder="Nama kecamatan baru (misal: Kalisat)" required
               class="min-w-60 flex-1 rounded-xl border border-neutral-300 px-3 py-2 text-sm focus:border-emerald-600 focus:outline-none">
        <button type="submit" class="rounded-xl bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">
            Tambah Kecamatan
        </button>
    </form>

    <div class="overflow-x-auto rounded-2xl border border-neutral-200 bg-white shadow-xs">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-neutral-200 bg-neutral-50 text-xs text-neutral-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Nama Kecamatan</th>
                    <th class="px-4 py-3 text-right">Gudang</th>
                    <th class="px-4 py-3 text-right">Petugas</th>
                    <th class="px-4 py-3 text-right">Petani</th>
                    <th class="px-4 py-3 text-right">Lahan</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($districts as $district)
                    <tr class="border-b border-neutral-100 last:border-0">
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('districts.update', $district) }}" class="flex items-center gap-2">
                                @csrf
                                @method('PUT')
                                <input type="text" name="name" value="{{ $district->name }}" class="rounded-lg border border-neutral-200 px-2.5 py-1 text-sm">
                                <button type="submit" class="rounded-lg border border-neutral-300 px-2.5 py-1 text-xs font-medium hover:bg-neutral-50">Simpan</button>
                            </form>
                        </td>
                        <td class="px-4 py-3 text-right">{{ $district->warehouses_count }}</td>
                        <td class="px-4 py-3 text-right">{{ $district->field_officers_count }}</td>
                        <td class="px-4 py-3 text-right">{{ $district->farmers_count }}</td>
                        <td class="px-4 py-3 text-right">{{ $district->fields_count }}</td>
                        <td class="px-4 py-3 text-right">
                            <form method="POST" action="{{ route('districts.destroy', $district) }}" onsubmit="return confirm('Arsipkan kecamatan ini? Data akan dinonaktifkan dari pilihan aktif, sementara riwayat transaksi yang sudah tercatat tetap tersimpan aman.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-medium text-rose-600 hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-neutral-400">Belum ada data kecamatan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
