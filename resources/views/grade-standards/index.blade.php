@extends('layouts.app')

@section('title', 'Standar Grade Mutu')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-neutral-900">Standar Grade Mutu Daun</h1>
        <p class="text-sm text-neutral-500">Acuan kelembaban, keutuhan daun, warna, dan harga referensi per kg untuk rekomendasi grading.</p>
    </div>

    @can('create', \App\Models\GradeStandard::class)
        <form method="POST" action="{{ route('grade-standards.store') }}" class="grid gap-3 rounded-2xl border border-neutral-200 bg-white p-4 shadow-xs md:grid-cols-4">
            @csrf
            <select name="leaf_position" required class="rounded-xl border border-neutral-300 px-3 py-2 text-sm">
                <option value="wrapper">Wrapper</option>
                <option value="binder">Binder</option>
                <option value="filler">Filler</option>
            </select>
            <select name="grade" required class="rounded-xl border border-neutral-300 px-3 py-2 text-sm">
                <option value="A">Grade A</option>
                <option value="B">Grade B</option>
                <option value="C">Grade C</option>
            </select>
            <input type="number" step="0.01" name="min_moisture" placeholder="Min Kelembaban (%)" class="rounded-xl border border-neutral-300 px-3 py-2 text-sm">
            <input type="number" step="0.01" name="max_moisture" placeholder="Maks Kelembaban (%)" class="rounded-xl border border-neutral-300 px-3 py-2 text-sm">
            <input type="number" step="0.01" name="min_integrity" placeholder="Min Keutuhan (%)" class="rounded-xl border border-neutral-300 px-3 py-2 text-sm">
            <input type="text" name="color_criteria" placeholder="Kriteria warna" class="rounded-xl border border-neutral-300 px-3 py-2 text-sm">
            <input type="number" step="100" name="reference_price_per_kg" placeholder="Harga referensi / kg (opsional)" class="rounded-xl border border-neutral-300 px-3 py-2 text-sm">
            <button type="submit" class="rounded-xl bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Tambah Standar</button>
        </form>
    @endcan

    <div class="overflow-x-auto rounded-2xl border border-neutral-200 bg-white shadow-xs">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-neutral-200 bg-neutral-50 text-xs text-neutral-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Bagian Daun</th>
                    <th class="px-4 py-3">Grade</th>
                    <th class="px-4 py-3">Kelembaban</th>
                    <th class="px-4 py-3">Min. Keutuhan</th>
                    <th class="px-4 py-3">Kriteria Warna</th>
                    <th class="px-4 py-3 text-right">Harga Ref. / kg</th>
                    @can('create', \App\Models\GradeStandard::class)
                        <th class="px-4 py-3 text-right">Aksi</th>
                    @endcan
                </tr>
            </thead>
            <tbody>
                @forelse ($gradeStandards as $gs)
                    <tr class="border-b border-neutral-100 last:border-0">
                        <td class="px-4 py-3 capitalize font-medium">{{ $gs->leaf_position }}</td>
                        <td class="px-4 py-3 font-bold">Grade {{ $gs->grade }}</td>
                        <td class="px-4 py-3">{{ $gs->min_moisture ?? '-' }}% – {{ $gs->max_moisture ?? '-' }}%</td>
                        <td class="px-4 py-3">≥ {{ $gs->min_integrity ?? '-' }}%</td>
                        <td class="px-4 py-3">{{ $gs->color_criteria ?? '—' }}</td>
                        <td class="px-4 py-3 text-right">
                            {{ $gs->reference_price_per_kg ? 'Rp '.number_format((float) $gs->reference_price_per_kg, 0, ',', '.') : '—' }}
                        </td>
                        @can('create', \App\Models\GradeStandard::class)
                            <td class="px-4 py-3 text-right">
                                <form method="POST" action="{{ route('grade-standards.destroy', $gs) }}" onsubmit="return confirm('Arsipkan standar grade ini? Data akan dinonaktifkan dari pilihan aktif, sementara riwayat transaksi yang sudah tercatat tetap tersimpan aman.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-medium text-rose-600 hover:underline">Hapus</button>
                                </form>
                            </td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-6 text-center text-neutral-400">Belum ada standar grade.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
