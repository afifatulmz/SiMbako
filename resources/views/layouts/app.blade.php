<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — SiMbako</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-simbako.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-screen bg-stone-50 font-sans text-stone-800 antialiased">
@php
    $authUser = auth()->user();
    $activeSeason = \App\Models\Season::where('is_active', true)->first();
    $roleLabels = [
        'admin_operator' => 'Admin Operator',
        'admin_gudang' => 'Admin Gudang',
        'petugas_lapangan' => 'Petugas Lapangan',
        'petani' => 'Petani Mitra',
    ];
    $roleBadgeClasses = [
        'admin_operator' => 'bg-stone-800 text-stone-100 border-stone-700',
        'admin_gudang' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        'petugas_lapangan' => 'bg-amber-100 text-amber-800 border-amber-200',
        'petani' => 'bg-sky-100 text-sky-800 border-sky-200',
    ];
    $iconDashboard = 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6';
    $iconFarmers = 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z';
    $iconFields = 'M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7';
    $iconSchedules = 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z';
    $iconHarvests = 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2';
    $iconInspections = 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z';
    $iconVarieties = 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253';
    $iconGrades = 'M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3';
    $iconReports = 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z';
    $iconSeasons = 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z';
    $iconUsers = 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197';
    $iconDistricts = 'M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z';
    $iconWarehouses = 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5';

    $menuGroups = match ($authUser?->role) {
        'admin_operator' => [
            'UTAMA' => [
                ['Dashboard', 'dashboard', $iconDashboard, ['admin_operator']],
            ],
            'MASTER GLOBAL' => [
                ['Master Kecamatan', 'districts.index', $iconDistricts, ['admin_operator']],
                ['Master Gudang', 'warehouses.index', $iconWarehouses, ['admin_operator']],
                ['Musim Tanam', 'seasons.index', $iconSeasons, ['admin_operator']],
                ['Manajemen Akun', 'users.index', $iconUsers, ['admin_operator']],
            ],
            'MONITORING & LAPORAN' => [
                ['Laporan', 'reports.index', $iconReports, ['admin_operator']],
            ],
        ],
        'admin_gudang' => [
            'Utama' => [
                ['Dashboard', 'dashboard', $iconDashboard, ['admin_gudang']],
            ],
            'Kebun & Kemitraan' => [
                ['Petani Mitra', 'farmers.index', $iconFarmers, ['admin_gudang']],
                ['Lahan Tembakau', 'fields.index', $iconFields, ['admin_gudang']],
                ['Jadwal Tanam', 'schedules.index', $iconSchedules, ['admin_gudang']],
            ],
            'Gudang & Mutu' => [
                ['Setoran Panen', 'harvests.index', $iconHarvests, ['admin_gudang']],
                ['Grading Mutu', 'inspections.index', $iconInspections, ['admin_gudang']],
                ['Varietas', 'varieties.index', $iconVarieties, ['admin_gudang']],
                ['Standar Grade', 'grade-standards.index', $iconGrades, ['admin_gudang']],
                ['Laporan', 'reports.index', $iconReports, ['admin_gudang']],
            ],
            'Administrasi' => [
                ['Manajemen Akun', 'users.index', $iconUsers, ['admin_gudang']],
            ],
        ],
        'petugas_lapangan' => [
            'Utama' => [
                ['Dashboard', 'dashboard', $iconDashboard, ['petugas_lapangan']],
            ],
            'Kebun & Kemitraan' => [
                ['Petani Mitra', 'farmers.index', $iconFarmers, ['petugas_lapangan']],
                ['Lahan Tembakau', 'fields.index', $iconFields, ['petugas_lapangan']],
                ['Jadwal Tanam', 'schedules.index', $iconSchedules, ['petugas_lapangan']],
            ],
        ],
        'petani' => [
            'Utama' => [
                ['Dashboard', 'dashboard', $iconDashboard, ['petani']],
            ],
            'Portal Petani' => [
                ['Lahan Saya', 'fields.index', $iconFields, ['petani']],
                ['Jadwal Tanam', 'schedules.index', $iconSchedules, ['petani']],
                ['Riwayat Panen', 'harvests.index', $iconHarvests, ['petani']],
            ],
        ],
        default => [],
    };

    $bottomNav = match ($authUser?->role) {
        'admin_operator' => [
            ['Dasbor', 'dashboard', 'dashboard', $iconDashboard],
            ['Kecamatan', 'districts.index', 'districts.*', $iconDistricts],
            ['Gudang', 'warehouses.index', 'warehouses.*', $iconWarehouses],
            ['Musim', 'seasons.index', 'seasons.*', $iconSeasons],
            ['Akun', 'users.index', 'users.*', $iconUsers],
        ],
        'petugas_lapangan' => [
            ['Dasbor', 'dashboard', 'dashboard', $iconDashboard],
            ['Petani', 'farmers.index', 'farmers.*', $iconFarmers],
            ['Lahan', 'fields.index', 'fields.*', $iconFields],
            ['Jadwal', 'schedules.index', 'schedules.*', $iconSchedules],
        ],
        'petani' => [
            ['Dasbor', 'dashboard', 'dashboard', $iconDashboard],
            ['Lahan', 'fields.index', 'fields.*', $iconFields],
            ['Jadwal', 'schedules.index', 'schedules.*', $iconSchedules],
            ['Panen', 'harvests.index', 'harvests.*', $iconHarvests],
        ],
        default => [
            ['Dasbor', 'dashboard', 'dashboard', $iconDashboard],
            ['Petani', 'farmers.index', 'farmers.*', $iconFarmers],
            ['Lahan', 'fields.index', 'fields.*', $iconFields],
            ['Jadwal', 'schedules.index', 'schedules.*', $iconSchedules],
            ['Panen', 'harvests.index', 'harvests.*', $iconHarvests],
        ],
    };
@endphp

<div class="flex min-h-screen">
    {{-- Sidebar Desktop --}}
    <aside class="hidden w-64 shrink-0 flex-col border-r border-emerald-900/80 bg-linear-to-b from-emerald-950 via-emerald-950 to-stone-950 text-emerald-50 md:sticky md:top-0 md:flex md:h-screen">
        <div class="flex h-16 shrink-0 items-center gap-3 border-b border-emerald-900/70 px-5">
            <img src="{{ asset('images/logo-simbako.png') }}" alt="Logo SiMbako" class="h-10 w-10 shrink-0 rounded-xl bg-white object-contain p-1 shadow-sm ring-1 ring-white/20">
            <div class="min-w-0">
                <p class="truncate text-base font-bold tracking-tight text-white">SiMbako</p>
                <p class="truncate text-[11px] text-emerald-300/90">Kemitraan Tembakau Jember</p>
            </div>
        </div>

        <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-4 text-sm">
            @foreach ($menuGroups as $groupLabel => $items)
                @php
                    $groupItems = array_filter($items, fn ($item) => $authUser && in_array($authUser->role, $item[3], true));
                @endphp
                @if (! empty($groupItems))
                    <div>
                        <p class="mb-2 px-3 text-[10px] font-semibold tracking-wider text-emerald-400/75 uppercase">{{ $groupLabel }}</p>
                        <div class="space-y-1">
                            @foreach ($groupItems as [$label, $route, $icon, $roles])
                                @php $active = request()->routeIs(str($route)->beforeLast('.').'*'); @endphp
                                <a href="{{ route($route) }}"
                                   class="flex items-center gap-3 rounded-xl px-3 py-2 text-[13px] transition {{ $active ? 'bg-linear-to-r from-emerald-800 to-emerald-700/90 font-semibold text-white ring-1 ring-emerald-500/40 shadow-sm' : 'text-emerald-100/80 hover:bg-white/5 hover:text-white' }}">
                                    <svg class="h-4 w-4 shrink-0 {{ $active ? 'text-amber-300' : 'text-emerald-300/80' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/>
                                    </svg>
                                    <span class="truncate">{{ $label }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
        </nav>

        <div class="m-3 rounded-xl border border-white/10 bg-white/5 px-4 py-3 text-xs text-emerald-200 backdrop-blur-xs">
            <p class="truncate font-semibold text-white"><x-relation-label :model="$authUser?->warehouse" fallback="Pusat Lintas Gudang" /></p>
            <p class="mt-1 truncate text-[11px] text-emerald-300/90">Musim: {{ $activeSeason?->name ?? 'Belum diatur' }}</p>
            @if ($authUser?->isRole('petugas_lapangan') && $authUser?->fieldOfficer?->district)
                <p class="mt-0.5 truncate text-[11px] text-amber-300">Binaan: Kec. <x-relation-label :model="$authUser->fieldOfficer->district" /></p>
            @endif
        </div>
    </aside>

    {{-- Konten Utama --}}
    <div class="flex min-w-0 flex-1 flex-col pb-20 md:pb-0">
        <header class="sticky top-0 z-20 flex h-16 shrink-0 items-center justify-between gap-3 border-b border-stone-200/90 bg-white/90 px-4 shadow-2xs backdrop-blur-md md:px-6">
            <div class="flex items-center gap-3">
                <button type="button" onclick="document.getElementById('mobile-drawer').classList.toggle('hidden')"
                        class="rounded-xl border border-stone-200 bg-stone-50 p-2 text-stone-700 hover:bg-stone-100 md:hidden" aria-label="Buka menu">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <div class="md:hidden">
                    <p class="text-sm font-bold text-emerald-900">SiMbako</p>
                    <p class="text-[11px] text-stone-500">{{ $authUser?->warehouse?->name ?? 'Pusat' }}</p>
                </div>
                <div class="hidden items-center gap-2.5 text-xs text-stone-600 md:flex">
                    <span class="inline-flex items-center gap-1.5 rounded-lg border border-stone-200 bg-stone-100/80 px-2.5 py-1 font-medium text-stone-700">
                        <svg class="h-3.5 w-3.5 text-emerald-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5"/>
                        </svg>
                        <span>{{ $authUser?->warehouse?->name ?? 'Lintas Gudang (Pusat)' }}</span>
                    </span>
                    <span class="text-stone-300">•</span>
                    <span class="inline-flex items-center gap-1.5 text-stone-500">
                        <svg class="h-3.5 w-3.5 text-stone-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span>{{ now()->translatedFormat('l, d F Y') }}</span>
                    </span>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <div class="flex items-center gap-2.5">
                    <div class="hidden text-right sm:block">
                        <p class="text-sm font-semibold leading-tight text-stone-800">{{ $authUser?->name }}</p>
                        <span class="mt-0.5 inline-block rounded-full border px-2 py-0.5 text-[10px] font-semibold {{ $roleBadgeClasses[$authUser?->role] ?? 'bg-stone-100 text-stone-700 border-stone-200' }}">
                            {{ $roleLabels[$authUser?->role] ?? $authUser?->role }}
                        </span>
                    </div>
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-800 text-xs font-bold text-white shadow-xs ring-2 ring-emerald-100">
                        {{ strtoupper(mb_substr((string) $authUser?->name, 0, 1)) }}
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs font-semibold text-stone-700 shadow-2xs transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-700">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </header>

        {{-- Drawer Mobile --}}
        <div id="mobile-drawer" class="hidden border-b border-emerald-900 bg-emerald-950 px-4 py-4 text-emerald-50 md:hidden">
            <div class="space-y-4">
                @foreach ($menuGroups as $groupLabel => $items)
                    @php
                        $groupItems = array_filter($items, fn ($item) => $authUser && in_array($authUser->role, $item[3], true));
                    @endphp
                    @if (! empty($groupItems))
                        <div>
                            <p class="mb-1.5 text-[10px] font-semibold tracking-wider text-emerald-400 uppercase">{{ $groupLabel }}</p>
                            <div class="grid grid-cols-2 gap-2 text-xs">
                                @foreach ($groupItems as [$label, $route, $icon, $roles])
                                    <a href="{{ route($route) }}"
                                       class="flex items-center gap-2 rounded-xl px-3 py-2.5 {{ request()->routeIs(str($route)->beforeLast('.').'*') ? 'bg-emerald-800 font-semibold text-white' : 'bg-emerald-900/60 text-emerald-100' }}">
                                        <span class="truncate">{{ $label }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>

        <main class="mx-auto w-full max-w-7xl flex-1 p-4 md:p-6">
            @if (session('status'))
                <div class="mb-5 flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 shadow-xs">
                    <svg class="h-5 w-5 shrink-0 text-emerald-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 shadow-xs">
                    <p class="font-semibold">Periksa kembali input Anda:</p>
                    <ul class="mt-1 list-disc pl-5 text-xs">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if (! request()->routeIs('dashboard'))
                <div class="mb-5">
                    <x-quick-shortcuts />
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

{{-- Bottom Navigation Mobile-First --}}
<nav class="fixed inset-x-0 bottom-0 z-20 grid {{ count($bottomNav) === 4 ? 'grid-cols-4' : 'grid-cols-5' }} border-t border-stone-200 bg-white/95 text-[11px] text-stone-600 shadow-lg backdrop-blur-md md:hidden">
    @foreach ($bottomNav as [$label, $routeName, $pattern, $icon])
        <a href="{{ route($routeName) }}" class="flex flex-col items-center gap-0.5 py-2 {{ request()->routeIs($pattern) ? 'font-bold text-emerald-800' : 'text-stone-500' }}">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
            <span>{{ $label }}</span>
        </a>
    @endforeach
</nav>

@stack('scripts')
</body>
</html>
