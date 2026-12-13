@props([
    'inline' => false,
    'pendingSubmissions' => null,
    'verifyRoute' => null,
])

@php
    $authUser = auth()->user();

    if ($authUser?->isRole('admin_gudang') && ($pendingSubmissions === null || $verifyRoute === null)) {
        $pendingFarmersCount = \App\Models\Farmer::forUser($authUser)
            ->whereIn('status', ['menunggu_verifikasi', 'menunggu_persetujuan'])
            ->count();
        $pendingFieldsCount = \App\Models\Field::forUser($authUser)
            ->where('status', 'menunggu_verifikasi')
            ->count();
        $pendingSubmissions ??= $pendingFarmersCount + $pendingFieldsCount;
        $verifyRoute ??= ($pendingFieldsCount === 0 && $pendingFarmersCount > 0)
            ? route('farmers.index', ['status' => 'menunggu_verifikasi'])
            : route('fields.index', ['status' => 'menunggu_verifikasi']);
    }

    $primaryBtn = 'bg-emerald-800 text-white shadow-xs hover:bg-emerald-700';
    $accentBtn = 'bg-amber-600 text-white shadow-xs hover:bg-amber-700';
    $outlineBtn = 'border border-emerald-800/30 bg-white text-emerald-900 shadow-2xs hover:bg-emerald-50';
    $neutralBtn = 'border border-stone-300 bg-white text-stone-800 shadow-2xs hover:bg-stone-50';

    $shortcuts = match ($authUser?->role) {
        'admin_operator' => [
            ['Master Gudang', route('warehouses.index'), 'warehouses.*', $primaryBtn, null],
            ['Master Kecamatan', route('districts.index'), 'districts.*', $outlineBtn, null],
            ['Musim Tanam', route('seasons.index'), 'seasons.*', $neutralBtn, null],
            ['Manajemen Akun Admin Gudang', route('users.index'), 'users.*', $accentBtn, null],
        ],
        'admin_gudang' => [
            ['+ Setoran Panen', route('harvests.create'), 'harvests.create', $accentBtn, null],
            ['Input Grading Mutu', route('inspections.create'), 'inspections.create', $primaryBtn, null],
            ['Verifikasi Petani & Lahan', $verifyRoute, ['fields.index', 'farmers.index'], $outlineBtn, ((int) $pendingSubmissions) > 0 ? (int) $pendingSubmissions : null],
            ['Jadwal Tanam', route('schedules.index'), 'schedules.*', $neutralBtn, null],
        ],
        'petugas_lapangan' => [
            ['+ Daftarkan Petani Mitra', route('farmers.create'), 'farmers.create', $primaryBtn, null],
            ['+ Daftarkan Plot Lahan', route('fields.create'), 'fields.create', $outlineBtn, null],
            ['Catat Realisasi Jadwal', route('schedules.index'), 'schedules.*', $accentBtn, null],
        ],
        'petani' => [
            ['Lahan Saya', route('fields.index'), 'fields.*', $primaryBtn, null],
            ['Jadwal Tanam', route('schedules.index'), 'schedules.*', $outlineBtn, null],
            ['Riwayat Panen & Nota PDF', route('harvests.index'), 'harvests.*', $accentBtn, null],
        ],
        default => [],
    };

    $navLabel = $authUser?->isRole('admin_operator')
        ? 'Navigasi Cepat Master Global'
        : 'Navigasi Cepat';
@endphp

@if (! empty($shortcuts))
    <nav aria-label="{{ $navLabel }}" data-dashboard-shortcuts
         class="{{ $inline ? 'flex flex-wrap items-center gap-2' : 'flex flex-wrap items-center gap-2 rounded-2xl border border-stone-200 bg-white p-2.5 shadow-xs' }}">
        @if (! $inline)
            <a href="{{ route('dashboard') }}"
               class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-stone-50 px-3 py-2 text-xs font-semibold text-stone-700 transition hover:bg-stone-100 hover:text-stone-900">
                <svg class="h-3.5 w-3.5 text-emerald-800" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                </svg>
                <span>Dashboard</span>
            </a>
        @endif

        @foreach ($shortcuts as [$label, $href, $pattern, $btnClass, $badgeCount])
            @php
                $isActive = ! $inline && request()->routeIs($pattern);
            @endphp
            <a href="{{ $href }}"
               class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-semibold transition hover:-translate-y-0.5 {{ $inline ? $btnClass : ($isActive ? 'bg-emerald-900 text-white ring-2 ring-emerald-400/50 shadow-xs' : $btnClass) }}">
                <span>{{ $label }}</span>
                @if ($badgeCount !== null)
                    <span class="rounded-full bg-amber-400 px-1.5 py-0.5 text-[10px] font-bold text-stone-900 tabular-nums">{{ $badgeCount }}</span>
                @endif
            </a>
        @endforeach
    </nav>
@endif
