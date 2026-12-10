@extends('layouts.app')

@section('title', 'Gudang Mitra')

@section('content')
<div class="space-y-6">
    <x-operator-master-tabs />
    <div>
        <h1 class="text-2xl font-bold text-neutral-900">Master Gudang Mitra</h1>
        <p class="text-sm text-neutral-500">Kelola unit gudang kemitraan tembakau di Kabupaten Jember.</p>
    </div>

    <form method="POST" action="{{ route('warehouses.store') }}" class="grid gap-3 rounded-2xl border border-neutral-200 bg-white p-4 shadow-xs md:grid-cols-5">
        @csrf
        <input type="text" name="code" placeholder="Kode (mis: GDG-JBR-02)" required class="rounded-xl border border-neutral-300 px-3 py-2 text-sm">
        <input type="text" name="name" placeholder="Nama Gudang" required class="rounded-xl border border-neutral-300 px-3 py-2 text-sm">
        <select name="district_id" class="rounded-xl border border-neutral-300 px-3 py-2 text-sm">
            <option value="">-- Pilih Kecamatan --</option>
            @foreach ($districts as $district)
                <option value="{{ $district->id }}">{{ $district->name }}</option>
            @endforeach
        </select>
        <input type="text" name="phone" placeholder="Telepon" class="rounded-xl border border-neutral-300 px-3 py-2 text-sm">
        <button type="submit" class="rounded-xl bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Tambah Gudang</button>
        <input type="text" name="address" placeholder="Alamat lengkap gudang" class="rounded-xl border border-neutral-300 px-3 py-2 text-sm md:col-span-5">
    </form>

    <div class="overflow-x-auto rounded-2xl border border-neutral-200 bg-white shadow-xs">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-neutral-200 bg-neutral-50 text-xs text-neutral-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Kode</th>
                    <th class="px-4 py-3">Nama Gudang</th>
                    <th class="px-4 py-3">Kecamatan</th>
                    <th class="px-4 py-3">Telepon</th>
                    <th class="px-4 py-3 text-right">Petani / Lahan</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($warehouses as $wh)
                    <tr class="border-b border-neutral-100 last:border-0">
                        <td class="px-4 py-3 font-mono text-xs">{{ $wh->code }}</td>
                        <td class="px-4 py-3 font-medium">
                            {{ $wh->name }}
                            @if ($wh->address)
                                <p class="text-xs text-neutral-400">{{ $wh->address }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3"><x-relation-label :model="$wh->district" /></td>
                        <td class="px-4 py-3">{{ $wh->phone ?? '—' }}</td>
                        <td class="px-4 py-3 text-right">{{ $wh->farmers_count }} / {{ $wh->fields_count }}</td>
                        <td class="px-4 py-3 text-right">
                            <form method="POST" action="{{ route('warehouses.destroy', $wh) }}" onsubmit="return confirm('Arsipkan gudang mitra ini? Data akan dinonaktifkan dari pilihan aktif, sementara riwayat transaksi yang sudah tercatat tetap tersimpan aman.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-medium text-rose-600 hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-neutral-400">Belum ada gudang mitra.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
