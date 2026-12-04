@props(['status'])

@php
    $normalized = strtolower((string) $status);
    $styles = match ($normalized) {
        'aktif', 'disetujui', 'selesai' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        'menunggu_persetujuan', 'menunggu_verifikasi', 'dijadwalkan' => 'bg-amber-100 text-amber-800 border-amber-200',
        'ditolak', 'terlambat', 'nonaktif' => 'bg-rose-100 text-rose-800 border-rose-200',
        default => 'bg-stone-100 text-stone-700 border-stone-200',
    };
    $label = str_replace('_', ' ', $normalized);
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold capitalize {$styles}"]) }}>
    {{ $label }}
</span>

