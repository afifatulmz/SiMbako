@extends('layouts.app')

@section('title', $farmer->full_name)

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <span class="font-mono text-xs font-semibold text-emerald-700">{{ $farmer->code }}</span>
            <h1 class="text-2xl font-bold text-neutral-900">{{ $farmer->full_name }}</h1>
            <p class="text-sm text-neutral-500">
                Kec. <x-relation-label :model="$farmer->district" /> • Gudang <x-relation-label :model="$farmer->warehouse" />
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            @can('update', $farmer)
                <a href="{{ route('farmers.edit', $farmer) }}" class="rounded-xl border border-neutral-300 bg-white px-4 py-2 text-xs font-semibold text-neutral-700">Edit Profil</a>
            @endcan
            @can('create', \App\Models\Field::class)
                <a href="{{ route('fields.create', ['farmer_id' => $farmer->id]) }}" class="rounded-xl bg-emerald-700 px-4 py-2 text-xs font-semibold text-white">+ Tambah Lahan</a>
            @endcan
            @can('delete', $farmer)
                <form method="POST" action="{{ route('farmers.destroy', $farmer) }}" onsubmit="return confirm('Arsipkan data petani ini? Profil akan dinonaktifkan dari pilihan aktif, sementara riwayat lahan dan panen yang sudah tercatat tetap tersimpan aman.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-xl border border-rose-200 bg-white px-4 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50">Hapus Petani</button>
                </form>
            @endcan
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-4 rounded-2xl border border-neutral-200 bg-white p-5 shadow-xs">
            <h2 class="font-semibold text-neutral-900">Informasi Petani</h2>
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-neutral-500">Status</dt><dd class="font-semibold">{{ $farmer->status }}</dd></div>
                <div class="flex justify-between"><dt class="text-neutral-500">NIK (Terenkripsi)</dt><dd class="font-mono">{{ $farmer->masked_nik ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-neutral-500">Email</dt><dd>{{ $farmer->email ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-neutral-500">Telepon</dt><dd>{{ $farmer->phone ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-neutral-500">Tautan Akun</dt><dd>{{ $farmer->user ? 'Tertaut ('.$farmer->user->email.')' : 'Belum tertaut' }}</dd></div>
            </dl>
            @if ($farmer->address)
                <p class="rounded-xl bg-neutral-50 p-3 text-xs text-neutral-600">{{ $farmer->address }}</p>
            @endif

            @if (in_array($farmer->status, ['menunggu_verifikasi', 'menunggu_persetujuan'], true))
                @can('approve', $farmer)
                    <form method="POST" action="{{ route('farmers.status', $farmer) }}" class="space-y-2 border-t border-neutral-100 pt-4">
                        @csrf
                        @method('PATCH')
                        <p class="text-xs font-semibold text-neutral-700">Verifikasi Admin Gudang</p>
                        <input type="text" name="note" placeholder="Catatan / alasan penolakan (wajib jika ditolak)"
                               class="w-full rounded-xl border border-neutral-300 px-3 py-2 text-xs">
                        <div class="flex gap-2">
                            <button type="submit" name="status" value="aktif" class="flex-1 rounded-xl bg-emerald-700 px-3 py-2 text-xs font-semibold text-white">Setujui / Konfirmasi</button>
                            <button type="submit" name="status" value="ditolak" class="flex-1 rounded-xl bg-rose-600 px-3 py-2 text-xs font-semibold text-white">Tolak</button>
                        </div>
                    </form>
                @endcan
            @endif
        </div>

        <div class="space-y-4 lg:col-span-2">
            <div class="rounded-2xl border border-neutral-200 bg-white p-5 shadow-xs">
                <h2 class="mb-3 font-semibold text-neutral-900">Daftar Lahan Milik Petani</h2>
                <div class="space-y-3">
                    @forelse ($farmer->fields as $field)
                        <a href="{{ route('fields.show', $field) }}" class="flex items-center justify-between rounded-xl border border-neutral-200 p-3 hover:bg-neutral-50">
                            <div>
                                <p class="font-medium text-neutral-900">{{ $field->name }}</p>
                                <p class="text-xs text-neutral-500">
                                    <x-relation-label :model="$field->variety" fallback="Tanpa varietas" /> • {{ $field->area_ha ?? '-' }} ha • <x-relation-label :model="$field->season" fallback="-" />
                                </p>
                            </div>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold
                                {{ $field->status === 'disetujui' ? 'bg-emerald-100 text-emerald-800' : ($field->status === 'ditolak' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800') }}">
                                {{ $field->status }}
                            </span>
                        </a>
                    @empty
                        <p class="text-sm text-neutral-400">Belum ada lahan terdaftar.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-2xl border border-neutral-200 bg-white p-5 shadow-xs">
                <h2 class="mb-3 font-semibold text-neutral-900">Riwayat Status</h2>
                <ul class="space-y-2 text-xs">
                    @forelse ($farmer->statusLogs as $log)
                        <li class="flex justify-between gap-3 border-b border-neutral-100 pb-2 last:border-0">
                            <div>
                                <span class="font-semibold">{{ $log->status }}</span>
                                @if ($log->note)
                                    — <span class="text-neutral-600">{{ $log->note }}</span>
                                @endif
                            </div>
                            <span class="shrink-0 text-neutral-400">{{ $log->created_at?->translatedFormat('d M Y H:i') }} ({{ $log->user?->name ?? 'Sistem' }})</span>
                        </li>
                    @empty
                        <li class="text-neutral-400">Belum ada riwayat log.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
