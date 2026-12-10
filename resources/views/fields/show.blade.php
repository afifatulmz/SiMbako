@extends('layouts.app')

@section('title', $field->name)

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
@endpush

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold
                {{ $field->status === 'disetujui' ? 'bg-emerald-100 text-emerald-800' : ($field->status === 'ditolak' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800') }}">
                {{ $field->status }}
            </span>
            <h1 class="mt-1 text-2xl font-bold text-neutral-900">{{ $field->name }}</h1>
            <p class="text-sm text-neutral-500">
                Petani:
                @if ($field->farmer && ! $field->farmer->trashed())
                    <a href="{{ route('farmers.show', $field->farmer) }}" class="font-medium text-emerald-700 hover:underline">{{ $field->farmer->full_name }}</a>
                @else
                    <x-relation-label :model="$field->farmer" attribute="full_name" />
                @endif
                • Kec. <x-relation-label :model="$field->district" />
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            @can('update', $field)
                <a href="{{ route('fields.edit', $field) }}" class="rounded-xl border border-neutral-300 bg-white px-4 py-2 text-xs font-semibold text-neutral-700">Edit Lahan</a>
            @endcan
            @can('create', \App\Models\Harvest::class)
                @if ($field->status === 'disetujui')
                    <a href="{{ route('harvests.create', ['field_id' => $field->id]) }}" class="rounded-xl bg-neutral-900 px-4 py-2 text-xs font-semibold text-white">+ Catat Panen</a>
                @endif
            @endcan
            @can('delete', $field)
                <form method="POST" action="{{ route('fields.destroy', $field) }}" onsubmit="return confirm('Arsipkan lahan ini? Lahan akan dinonaktifkan dari pilihan aktif.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-xl border border-rose-200 bg-white px-4 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50">Hapus Lahan</button>
                </form>
            @else
                @if (auth()->user()?->isRole('admin_gudang') && $field->warehouse_id === auth()->user()?->warehouse_id && $field->harvests->isNotEmpty())
                    <span class="inline-flex items-center rounded-xl border border-stone-200 bg-stone-100 px-3 py-2 text-xs font-medium text-stone-500">
                        Terkunci (memiliki catatan panen)
                    </span>
                @endif
            @endcan
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-4">
            <div class="rounded-2xl border border-neutral-200 bg-white p-5 shadow-xs">
                <h2 class="mb-3 font-semibold text-neutral-900">Spesifikasi Lahan</h2>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-neutral-500">Varietas</dt><dd class="font-medium"><x-relation-label :model="$field->variety" /></dd></div>
                    <div class="flex justify-between"><dt class="text-neutral-500">Musim</dt><dd><x-relation-label :model="$field->season" /></dd></div>
                    <div class="flex justify-between"><dt class="text-neutral-500">Luas</dt><dd>{{ $field->area_ha ? number_format((float) $field->area_ha, 2, ',', '.').' ha' : '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-neutral-500">Jenis Tanah</dt><dd>{{ $field->soil_type ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-neutral-500">Tanggal Tanam</dt><dd>{{ $field->planting_date?->translatedFormat('d M Y') ?? 'Belum diatur' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-neutral-500">Koordinat GPS</dt><dd class="font-mono text-xs">{{ $field->latitude && $field->longitude ? $field->latitude.', '.$field->longitude : '—' }}</dd></div>
                </dl>

                @if ($field->photo_path)
                    <img src="{{ asset('storage/'.$field->photo_path) }}" alt="Foto lahan {{ $field->name }}" class="mt-4 h-48 w-full rounded-xl object-cover">
                @endif
            </div>

            @if ($field->status === 'menunggu_verifikasi')
                @can('verify', $field)
                    <form method="POST" action="{{ route('fields.verify', $field) }}" class="space-y-3 rounded-2xl border border-neutral-200 bg-white p-5 shadow-xs">
                        @csrf
                        @method('PATCH')
                        <h2 class="font-semibold text-neutral-900">Verifikasi Admin Gudang</h2>
                        <div>
                            <label class="block text-xs font-medium text-neutral-700">Tanggal Tanam (Otomatis buat jadwal jika disetujui)</label>
                            <input type="date" name="planting_date" value="{{ old('planting_date', $field->planting_date?->toDateString() ?? now()->toDateString()) }}"
                                   class="mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-neutral-700">Catatan / Alasan Penolakan</label>
                            <input type="text" name="note" placeholder="Catatan verifikasi" class="mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2 text-xs">
                        </div>
                        <div class="flex gap-2">
                            <button type="submit" name="status" value="disetujui" class="flex-1 rounded-xl bg-emerald-700 px-3 py-2 text-xs font-semibold text-white">Setujui / Konfirmasi</button>
                            <button type="submit" name="status" value="ditolak" class="flex-1 rounded-xl bg-rose-600 px-3 py-2 text-xs font-semibold text-white">Tolak</button>
                        </div>
                    </form>
                @else
                    <div class="rounded-2xl border border-amber-200 bg-amber-50/70 p-5 text-xs text-amber-900 shadow-xs">
                        <h2 class="font-semibold">Status Verifikasi</h2>
                        <p class="mt-1 text-amber-800">Pengajuan lahan ini sedang menunggu verifikasi dari Admin Gudang.</p>
                    </div>
                @endcan
            @else
                <div class="rounded-2xl border border-neutral-200 bg-white p-5 shadow-xs">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-semibold text-neutral-900">Status Verifikasi</h2>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $field->status === 'disetujui' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-700' }}">
                            {{ $field->status }}
                        </span>
                    </div>
                    <dl class="mt-3 space-y-2 text-xs">
                        <div class="flex justify-between gap-2">
                            <dt class="text-neutral-500">Diverifikasi oleh</dt>
                            <dd class="font-medium text-neutral-800"><x-relation-label :model="$field->verifiedBy" fallback="Admin Gudang" /></dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-neutral-500">Waktu Verifikasi</dt>
                            <dd class="text-neutral-700">{{ $field->verified_at?->translatedFormat('d M Y H:i') ?? '—' }}</dd>
                        </div>
                    </dl>
                </div>
            @endif
        </div>

        <div class="space-y-6 lg:col-span-2">
            @if ($field->latitude && $field->longitude)
                <div class="rounded-2xl border border-neutral-200 bg-white p-4 shadow-xs">
                    <h2 class="mb-2 font-semibold text-neutral-900">Peta Lokasi Lahan</h2>
                    <div id="show-map" class="h-64 w-full rounded-xl border border-neutral-200"></div>
                </div>
            @endif

            <div class="rounded-2xl border border-neutral-200 bg-white p-5 shadow-xs">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-semibold text-neutral-900">Kalender &amp; Tahapan Budidaya</h2>
                    @can('verify', $field)
                        @if ($field->status === 'disetujui')
                            <form method="POST" action="{{ route('schedules.generate', $field) }}" class="flex items-center gap-2">
                                @csrf
                                <input type="date" name="planting_date" value="{{ $field->planting_date?->toDateString() ?? now()->toDateString() }}" required
                                       class="rounded-lg border border-neutral-300 px-2 py-1 text-xs">
                                <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white">Generate Ulang Jadwal</button>
                            </form>
                        @endif
                    @endcan
                </div>

                <div class="space-y-3">
                    @forelse ($field->plantingSchedules as $schedule)
                        @php $eff = $schedule->effectiveStatus(); @endphp
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-neutral-200 p-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-800">{{ $schedule->sequence_order }}</span>
                                    <p class="font-medium text-neutral-900">{{ $schedule->stage_name }}</p>
                                </div>
                                <p class="mt-1 text-xs text-neutral-500">
                                    Rencana: {{ $schedule->planned_date->translatedFormat('d M Y') }}
                                    • Realisasi:
                                    @if ($schedule->actual_date)
                                        <span class="font-semibold text-emerald-700">{{ $schedule->actual_date->translatedFormat('d M Y') }}</span>
                                    @else
                                        <span class="text-neutral-400">Belum dicatat</span>
                                    @endif
                                </p>
                            </div>

                            <div class="flex items-center gap-2">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold
                                    {{ $eff === 'selesai' ? 'bg-emerald-100 text-emerald-800' : ($eff === 'terlambat' ? 'bg-rose-100 text-rose-700' : 'bg-sky-100 text-sky-700') }}">
                                    {{ $eff }}
                                </span>
                                @can('update', $schedule)
                                    @if ($eff !== 'selesai')
                                        <form method="POST" action="{{ route('schedules.update', $schedule) }}" class="flex items-center gap-1.5">
                                            @csrf
                                            @method('PATCH')
                                            <input type="date" name="actual_date" value="{{ now()->toDateString() }}" class="rounded-lg border border-neutral-300 px-2 py-1 text-xs">
                                            <button type="submit" class="rounded-lg bg-neutral-900 px-2.5 py-1 text-xs font-semibold text-white">Selesai</button>
                                        </form>
                                    @endif
                                @endcan
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-neutral-400">Jadwal budidaya akan dibuat otomatis setelah lahan disetujui dan tanggal tanam terisi.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-2xl border border-neutral-200 bg-white p-5 shadow-xs">
                <h2 class="mb-3 font-semibold text-neutral-900">Riwayat Verifikasi</h2>
                <ul class="space-y-2 text-xs">
                    @forelse ($field->statusLogs as $log)
                        <li class="flex justify-between gap-2 border-b border-neutral-100 pb-2 last:border-0">
                            <span><strong>{{ $log->status }}</strong> {{ $log->note ? '— '.$log->note : '' }}</span>
                            <span class="text-neutral-400">{{ $log->created_at?->translatedFormat('d M Y H:i') }}</span>
                        </li>
                    @empty
                        <li class="text-neutral-400">Belum ada log.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection

@if ($field->latitude && $field->longitude)
@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const lat = {{ (float) $field->latitude }};
    const lng = {{ (float) $field->longitude }};
    const map = L.map('show-map').setView([lat, lng], 15);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(map);
    L.marker([lat, lng]).addTo(map).bindPopup(@json($field->name));
    @if ($field->boundary && isset($field->boundary['coordinates'][0]))
        const coords = @json($field->boundary['coordinates'][0]).map(([x, y]) => [y, x]);
        if (coords.length >= 3) {
            const poly = L.polygon(coords, { color: '#047857' }).addTo(map);
            map.fitBounds(poly.getBounds());
        }
    @endif
});
</script>
@endpush
@endif
