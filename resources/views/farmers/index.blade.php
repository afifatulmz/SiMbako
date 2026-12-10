@extends('layouts.app')

@section('title', 'Data Petani Mitra')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-stone-200 bg-white p-5 shadow-xs">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-stone-900 sm:text-2xl">Petani Mitra</h1>
            <p class="mt-0.5 text-xs text-stone-500">Data mitra tembakau terdaftar beserta status tautan akun.</p>
        </div>
        @can('create', \App\Models\Farmer::class)
            <a href="{{ route('farmers.create') }}" class="rounded-xl bg-emerald-800 px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-emerald-700 sm:text-sm">+ Daftarkan Petani</a>
        @endcan
    </div>

    {{-- Strip Ringkasan --}}
    <div class="grid grid-cols-3 gap-3">
        <div class="rounded-2xl border border-stone-200 bg-white px-4 py-3 shadow-xs">
            <p class="text-[11px] font-semibold text-stone-500">Total Terdata</p>
            <p class="mt-1 text-xl font-bold tabular-nums text-stone-900">{{ number_format($farmers->total()) }}</p>
        </div>
        <div class="rounded-2xl border border-stone-200 bg-white px-4 py-3 shadow-xs">
            <p class="text-[11px] font-semibold text-stone-500">Aktif (Halaman Ini)</p>
            <p class="mt-1 text-xl font-bold tabular-nums text-emerald-800">{{ $farmers->getCollection()->where('status', 'aktif')->count() }}</p>
        </div>
        <div class="rounded-2xl border border-stone-200 bg-white px-4 py-3 shadow-xs">
            <p class="text-[11px] font-semibold text-stone-500">Akun Tertaut</p>
            <p class="mt-1 text-xl font-bold tabular-nums text-amber-700">{{ $farmers->getCollection()->whereNotNull('user_id')->count() }}</p>
        </div>
    </div>

    <form method="GET" class="flex flex-wrap items-center gap-3 rounded-2xl border border-stone-200 bg-white p-3.5 shadow-xs">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama, kode, atau email..."
               class="min-w-52 flex-1 rounded-xl border border-stone-300 bg-stone-50/50 px-3.5 py-2 text-sm text-stone-800 focus:border-emerald-600 focus:bg-white focus:outline-none">
        <select name="status" class="rounded-xl border border-stone-300 bg-stone-50/50 px-3 py-2 text-sm text-stone-800 focus:border-emerald-600 focus:bg-white focus:outline-none">
            <option value="">Semua Status</option>
            @foreach (['menunggu_verifikasi', 'menunggu_persetujuan', 'aktif', 'nonaktif', 'ditolak'] as $st)
                <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-xl bg-stone-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-stone-800">Filter</button>
    </form>

    <div class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 bg-stone-50 text-[11px] font-semibold tracking-wider text-stone-500 uppercase">
                    <tr>
                        <th class="px-5 py-3">Kode</th>
                        <th class="px-5 py-3">Nama Petani</th>
                        <th class="px-5 py-3">NIK (Masked)</th>
                        <th class="px-5 py-3">Kecamatan</th>
                        <th class="px-5 py-3">Akun OAuth</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Lahan</th>
                        @if (auth()->user()?->isRole('admin_gudang'))
                            <th class="px-5 py-3 text-right">AKSI</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($farmers as $farmer)
                        <tr class="transition hover:bg-stone-50/80">
                            <td class="whitespace-nowrap px-5 py-3 font-mono text-xs">
                                <a href="{{ route('farmers.show', $farmer) }}" class="font-semibold text-emerald-800 hover:underline">{{ $farmer->code }}</a>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-2.5">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-xs font-bold text-emerald-800 ring-1 ring-emerald-200/70">
                                        {{ strtoupper(mb_substr((string) $farmer->full_name, 0, 1)) }}
                                    </span>
                                    <div class="min-w-0">
                                        <a href="{{ route('farmers.show', $farmer) }}" class="font-semibold text-stone-900 hover:underline">{{ $farmer->full_name }}</a>
                                        @if ($farmer->phone)
                                            <p class="text-xs text-stone-400">{{ $farmer->phone }}</p>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 font-mono text-xs text-stone-500">{{ $farmer->masked_nik ?? '—' }}</td>
                            <td class="px-5 py-3 text-stone-700"><x-relation-label :model="$farmer->district" /></td>
                            <td class="px-5 py-3 text-xs">
                                @if ($farmer->user_id)
                                    <span class="rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 font-semibold text-emerald-800">Tertaut</span>
                                @elseif ($farmer->email)
                                    <span class="text-stone-600">Siap ({{ $farmer->email }})</span>
                                @else
                                    <span class="text-stone-400">Tanpa akun</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3">
                                <span class="rounded-full border px-2.5 py-0.5 text-xs font-semibold
                                    {{ $farmer->status === 'aktif' ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : ($farmer->status === 'ditolak' ? 'border-rose-200 bg-rose-50 text-rose-700' : 'border-amber-200 bg-amber-50 text-amber-800') }}">
                                    {{ $farmer->status }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-right font-semibold tabular-nums text-stone-800">{{ $farmer->fields_count }}</td>
                            @if (auth()->user()?->isRole('admin_gudang'))
                                <td class="whitespace-nowrap px-5 py-3 text-right">
                                    @if ($farmer->status === 'menunggu_verifikasi' && auth()->user()?->can('approve', $farmer))
                                        <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                            <form method="POST" action="{{ route('farmers.status', $farmer) }}" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="aktif">
                                                <input type="hidden" name="redirect_to" value="index">
                                                <button type="submit" class="rounded-lg bg-emerald-700 px-2.5 py-1 text-xs font-semibold text-white transition hover:bg-emerald-800">
                                                    Setujui
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('farmers.status', $farmer) }}" class="inline-flex items-center gap-1">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="ditolak">
                                                <input type="hidden" name="redirect_to" value="index">
                                                <input type="text" name="note" required placeholder="Alasan tolak" class="w-28 rounded-lg border border-stone-300 px-2 py-1 text-xs text-stone-800 focus:border-rose-500 focus:outline-none">
                                                <button type="submit" class="rounded-lg bg-rose-600 px-2.5 py-1 text-xs font-semibold text-white transition hover:bg-rose-700">
                                                    Tolak
                                                </button>
                                            </form>
                                        </div>
                                    @else
                                        <a href="{{ route('farmers.show', $farmer) }}" class="text-xs font-semibold text-emerald-800 hover:underline">Detail</a>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ auth()->user()?->isRole('admin_gudang') ? 8 : 7 }}" class="px-5 py-8 text-center text-xs text-stone-400">Belum ada data petani mitra.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $farmers->links() }}
</div>
@endsection
