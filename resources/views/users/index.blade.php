@extends('layouts.app')

@section('title', 'Manajemen Akun')

@section('content')
@php $actor = auth()->user(); @endphp
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-neutral-900">Manajemen &amp; Verifikasi Akun</h1>
        <p class="text-sm text-neutral-500">
            @if ($actor->isRole('admin_operator'))
                Kelola akun Admin Gudang dan setujui pendaftaran akun pengguna.
            @else
                Kelola serta verifikasi akun Petugas Lapangan dan Petani Mitra untuk gudang Anda.
            @endif
        </p>
    </div>

    <form method="POST" action="{{ route('users.store') }}" class="grid gap-3 rounded-2xl border border-neutral-200 bg-white p-4 shadow-xs md:grid-cols-4">
        @csrf
        <input type="text" name="name" placeholder="Nama lengkap" required class="rounded-xl border border-neutral-300 px-3 py-2 text-sm">
        <input type="email" name="email" placeholder="Email Google" required class="rounded-xl border border-neutral-300 px-3 py-2 text-sm">
        <select name="role" required class="rounded-xl border border-neutral-300 px-3 py-2 text-sm">
            @if ($actor->isRole('admin_operator'))
                <option value="admin_gudang">Admin Gudang</option>
                <option value="petugas_lapangan">Petugas Lapangan</option>
                <option value="petani">Petani Mitra</option>
            @else
                <option value="petugas_lapangan">Petugas Lapangan</option>
                <option value="petani">Petani Mitra</option>
            @endif
        </select>
        @if ($actor->isRole('admin_operator'))
            <select name="warehouse_id" required class="rounded-xl border border-neutral-300 px-3 py-2 text-sm">
                <option value="">-- Pilih Gudang --</option>
                @foreach ($warehouses as $wh)
                    <option value="{{ $wh->id }}">{{ $wh->name }}</option>
                @endforeach
            </select>
        @else
            <select name="district_id" class="rounded-xl border border-neutral-300 px-3 py-2 text-sm">
                <option value="">-- Kecamatan Binaan --</option>
                @foreach ($districts as $district)
                    <option value="{{ $district->id }}">{{ $district->name }}</option>
                @endforeach
            </select>
        @endif
        <input type="text" name="phone" placeholder="No. HP" class="rounded-xl border border-neutral-300 px-3 py-2 text-sm">
        <input type="password" name="password" placeholder="Password (opsional, min 8)" class="rounded-xl border border-neutral-300 px-3 py-2 text-sm">
        @if ($actor->isRole('admin_operator'))
            <select name="district_id" class="rounded-xl border border-neutral-300 px-3 py-2 text-sm">
                <option value="">-- Kecamatan (Petugas/Petani) --</option>
                @foreach ($districts as $district)
                    <option value="{{ $district->id }}">{{ $district->name }}</option>
                @endforeach
            </select>
        @endif
        <button type="submit" class="rounded-xl bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Tambah Akun</button>
    </form>

    <div class="overflow-x-auto rounded-2xl border border-neutral-200 bg-white shadow-xs">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-neutral-200 bg-neutral-50 text-xs text-neutral-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Pengguna</th>
                    <th class="px-4 py-3">Role</th>
                    <th class="px-4 py-3">Gudang / Kecamatan</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Verifikasi / Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $target)
                    <tr class="border-b border-neutral-100 last:border-0">
                        <td class="px-4 py-3">
                            <p class="font-medium">{{ $target->name }}</p>
                            <p class="text-xs text-neutral-500">{{ $target->email }}</p>
                        </td>
                        <td class="px-4 py-3 text-xs font-semibold">{{ $target->role }}</td>
                        <td class="px-4 py-3 text-xs">
                            <p><x-relation-label :model="$target->warehouse" fallback="Belum ditentukan" /></p>
                            @if ($target->fieldOfficer?->district)
                                <p class="text-neutral-500">Kec. <x-relation-label :model="$target->fieldOfficer->district" /></p>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold
                                {{ $target->status === 'aktif' ? 'bg-emerald-100 text-emerald-800' : ($target->status === 'ditolak' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800') }}">
                                {{ $target->status }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            @if ($target->status === 'menunggu_persetujuan')
                                <form method="POST" action="{{ route('users.approve', $target) }}" class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    <select name="role" class="rounded-lg border border-neutral-300 px-2 py-1 text-xs">
                                        @if ($actor->isRole('admin_operator'))
                                            <option value="admin_gudang" @selected($target->role === 'admin_gudang')>admin_gudang</option>
                                        @endif
                                        <option value="petugas_lapangan" @selected($target->role === 'petugas_lapangan')>petugas_lapangan</option>
                                        <option value="petani" @selected($target->role === 'petani')>petani</option>
                                    </select>
                                    @if ($actor->isRole('admin_operator'))
                                        <select name="warehouse_id" class="rounded-lg border border-neutral-300 px-2 py-1 text-xs">
                                            <option value="">-- Gudang --</option>
                                            @foreach ($warehouses as $wh)
                                                <option value="{{ $wh->id }}" @selected($target->warehouse_id === $wh->id)>{{ $wh->name }}</option>
                                            @endforeach
                                        </select>
                                    @endif
                                    <select name="district_id" class="rounded-lg border border-neutral-300 px-2 py-1 text-xs">
                                        <option value="">-- Kecamatan --</option>
                                        @foreach ($districts as $district)
                                            <option value="{{ $district->id }}" @selected($target->fieldOfficer?->district_id === $district->id)>{{ $district->name }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" name="action" value="approve" class="rounded-lg bg-emerald-700 px-2.5 py-1 text-xs font-semibold text-white">Setujui</button>
                                    <input type="text" name="rejection_reason" placeholder="Alasan tolak" class="w-28 rounded-lg border border-neutral-300 px-2 py-1 text-xs">
                                    <button type="submit" name="action" value="reject" class="rounded-lg bg-rose-600 px-2.5 py-1 text-xs font-semibold text-white">Tolak</button>
                                </form>
                            @elseif ($target->id !== $actor->id && $target->role !== 'admin_operator')
                                <form method="POST" action="{{ route('users.approve', $target) }}" class="inline-flex flex-wrap items-center gap-2">
                                    @csrf
                                    <input type="hidden" name="action" value="{{ $target->status === 'aktif' ? 'deactivate' : 'approve' }}">
                                    @if ($target->status !== 'aktif' && $actor->isRole('admin_operator') && ! $target->warehouse_id)
                                        <select name="warehouse_id" required class="rounded-lg border border-neutral-300 px-2 py-1 text-xs">
                                            <option value="">-- Pilih Gudang --</option>
                                            @foreach ($warehouses as $wh)
                                                <option value="{{ $wh->id }}">{{ $wh->name }}</option>
                                            @endforeach
                                        </select>
                                    @endif
                                    <button type="submit" class="text-xs font-medium text-neutral-700 hover:underline">
                                        {{ $target->status === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                                @can('delete', $target)
                                    <form method="POST" action="{{ route('users.destroy', $target) }}" class="ml-2 inline" onsubmit="return confirm('Arsipkan akun pengguna ini? Akun akan dinonaktifkan dari pilihan aktif, sementara riwayat transaksi yang sudah tercatat tetap tersimpan aman.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-medium text-rose-600 hover:underline">Hapus</button>
                                    </form>
                                @endcan
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-neutral-400">Belum ada akun pengguna.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $users->links() }}
</div>
@endsection
