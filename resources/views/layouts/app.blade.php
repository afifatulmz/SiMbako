<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — SiMbako</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-neutral-100 font-sans text-neutral-800 antialiased">
<div class="flex min-h-screen">

    {{-- ===== Sidebar ===== --}}
    <aside class="hidden w-64 shrink-0 flex-col bg-emerald-900 text-emerald-50 md:flex">
        <div class="flex items-center gap-3 border-b border-emerald-800 px-5 py-5">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-600 text-lg font-bold">S</div>
            <div>
                <p class="leading-tight font-bold">SiMbako</p>
                <p class="text-xs text-emerald-300">Kemitraan Tembakau Jember</p>
            </div>
        </div>

        <nav class="flex-1 space-y-1 px-3 py-4 text-sm">
            @php
                $menu = [
                    ['Dashboard', 'dashboard', 'M3 12h18M3 6h18M3 18h18'],
                    ['Data Petani', 'farmers.index', 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z'],
                    ['Lahan Tembakau', 'fields.index', 'M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7'],
                    ['Jadwal Tanam', 'seasons.index', 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
                    ['Panen', 'harvests.index', 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10'],
                    ['Grading Mutu', 'inspections.index', 'M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z'],
                    ['Laporan', 'reports.index', 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
                ];
            @endphp
            @foreach ($menu as [$label, $route, $icon])
                <a href="{{ \Illuminate\Support\Facades\Route::has($route) ? route($route) : '#' }}"
                   class="flex items-center gap-3 rounded-lg px-3 py-2 transition hover:bg-emerald-800 {{ request()->routeIs(str($route)->beforeLast('.').'*') ? 'bg-emerald-800 font-semibold' : '' }}">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/>
                    </svg>
                    {{ $label }}
                </a>
            @endforeach
        </nav>

        {{-- Info gudang aktif --}}
        <div class="border-t border-emerald-800 px-5 py-4 text-xs text-emerald-300">
            <p class="font-semibold text-emerald-100">Gudang Jember</p>
            <p>Musim tanam aktif: —</p>
        </div>
    </aside>

    {{-- ===== Konten ===== --}}
    <div class="flex min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-10 flex items-center justify-between gap-4 border-b border-neutral-200 bg-white px-4 py-3 md:px-6">
            <div class="flex items-center gap-3 md:hidden">
                <span class="font-bold text-emerald-900">SiMbako</span>
            </div>

            <div class="hidden text-sm text-neutral-500 md:block">
                {{ now()->translatedFormat('l, d F Y') }}
            </div>

            <div class="flex items-center gap-3">
                <div class="text-right text-sm">
                    <p class="font-semibold leading-tight">{{ auth()->user()?->name ?? 'Tamu (mode demo)' }}</p>
                    <p class="text-xs capitalize text-neutral-500">{{ auth()->user()?->role ?? 'belum login' }}</p>
                </div>
                <div class="flex h-9 w-9 items-center justify-center rounded-full bg-emerald-100 font-semibold text-emerald-800">
                    {{ mb_strtoupper(mb_substr(auth()->user()?->name ?? 'S', 0, 1)) }}
                </div>
            </div>
        </header>

        <main class="flex-1 p-4 md:p-6">
            @if (session('status'))
                <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('status') }}
                </div>
            @endif

            {{ $slot ?? '' }}
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
