@extends('layouts.app')

@section('title', 'Data Petani Mitra')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900">Petani Mitra</h1>
            <p class="text-sm text-neutral-500">Daftar petani mitra kemitraan tembakau (termasuk profil tanpa akun login).</p>
        </div>
        @can('create', \App\Models\Farmer::class)
            <a href="{{ route('farmers.create') }}" class="rounded-xl bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">+ Daftarkan Petani</a>
        @endcan
    </div>

    <form method="GET" class="flex flex-wrap gap-3 rounded-2xl border border-neutral-200 bg-white p-4 shadow-xs">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama, kode, atau email..."
               class="min-w-52 flex-1 rounded-xl border border-neutral-300 px-3 py-2 text-sm">
        <select name="status" class="rounded-xl border border-neutral-300 px-3 py-2 text-sm">
            <option value="">Semua Status</option>
            @foreach (['menunggu_persetujuan', 'aktif', 'nonaktif', 'ditolak'] as $st)
                <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-xl bg-neutral-900 px-4 py-2 text-sm font-semibold text-white">Filter</button>
    </form>

    <div class="overflow-x-auto rounded-2xl border border-neutral-200 bg-white shadow-xs">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-neutral-200 bg-neutral-50 text-xs text-neutral-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Kode</th>
                    <th class="px-4 py-3">Nama Petani</th>
                    <th class="px-4 py-3">NIK (Masked)</th>
                    <th class="px-4 py-3">Kecamatan</th>
                    <th class="px-4 py-3">Akun OAuth</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Lahan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($farmers as $farmer)
                    <tr class="border-b border-neutral-100 last:border-0 hover:bg-neutral-50/70">
                        <td class="px-4 py-3 font-mono text-xs">
                            <a href="{{ route('farmers.show', $farmer) }}" class="font-semibold text-emerald-700 hover:underline">{{ $farmer->code }}</a>
                        </td>
                        <td class="px-4 py-3">
                            <a href="{{ route('farmers.show', $farmer) }}" class="font-medium text-neutral-900 hover:underline">{{ $farmer->full_name }}</a>
                            @if ($farmer->phone)
                                <p class="text-xs text-neutral-500">{{ $farmer->phone }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3 font-mono text-xs text-neutral-600">{{ $farmer->masked_nik ?? '—' }}</td>
                        <td class="px-4 py-3"><x-relation-label :model="$farmer->district" /></td>
                        <td class="px-4 py-3 text-xs">
                            @if ($farmer->user_id)
                                <span class="rounded-full bg-emerald-100 px-2 py-0.5 font-medium text-emerald-800">Tertaut</span>
                            @elseif ($farmer->email)
                                <span class="text-neutral-600">Siap ditautkan ({{ $farmer->email }})</span>
                            @else
                                <span class="text-neutral-400">Tanpa akun</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold
                                {{ $farmer->status === 'aktif' ? 'bg-emerald-100 text-emerald-800' : ($farmer->status === 'ditolak' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800') }}">
                                {{ $farmer->status }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">{{ $farmer->fields_count }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-6 text-center text-neutral-400">Belum ada data petani mitra.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $farmers->links() }}
</div>
@endsection
