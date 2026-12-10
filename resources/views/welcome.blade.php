<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SiMbako — Sistem Informasi Manajemen Kemitraan Tembakau Jember</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-simbako.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-stone-50 text-stone-800 antialiased">
<div class="relative overflow-hidden bg-linear-to-br from-emerald-950 via-emerald-900 to-stone-900 text-white">
    <div class="pointer-events-none absolute -top-24 -left-24 h-80 w-80 rounded-full bg-emerald-500/15 blur-3xl"></div>
    <div class="pointer-events-none absolute -right-24 bottom-0 h-96 w-96 rounded-full bg-amber-500/15 blur-3xl"></div>

    <div class="relative mx-auto flex max-w-6xl flex-col px-6 pt-6 pb-14 md:pt-8 md:pb-20">
        <header class="flex items-center justify-between rounded-2xl border border-white/10 bg-white/5 px-4 py-3 backdrop-blur-md">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/logo-simbako.png') }}" alt="Logo SiMbako" class="h-10 w-10 rounded-xl bg-white object-contain p-1 shadow-sm">
                <div>
                    <p class="text-base font-bold tracking-tight text-white">SiMbako</p>
                    <p class="text-[11px] text-emerald-200/90">Kemitraan Tembakau Kabupaten Jember</p>
                </div>
            </div>
            <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-white px-4 py-2 text-xs font-semibold text-emerald-950 shadow-sm transition hover:bg-amber-50 sm:text-sm">
                <span>Masuk Portal</span>
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                </svg>
            </a>
        </header>

        <div class="mt-12 grid gap-10 lg:grid-cols-12 lg:items-center">
            <div class="space-y-6 lg:col-span-7">
                <div class="inline-flex items-center gap-2 rounded-full border border-amber-400/35 bg-amber-500/15 px-3.5 py-1 text-xs font-semibold text-amber-200">
                    <span class="h-1.5 w-1.5 rounded-full bg-amber-400"></span>
                    <span>Besuki Na-Oogst • Casturi • TBN</span>
                </div>
                <h1 class="text-3xl leading-tight font-bold tracking-tight sm:text-4xl lg:text-[42px]">
                    Sistem Informasi Manajemen <span class="text-amber-300">Kemitraan Tembakau</span> Jember
                </h1>
                <p class="max-w-xl text-sm leading-relaxed text-emerald-100/90 sm:text-base">
                    Platform terpadu untuk pendataan petani mitra, pemetaan GPS lahan, penjadwalan budidaya otomatis, pencatatan petik panen, hingga transparansi grading mutu daun tembakau.
                </p>
                <div class="flex flex-wrap gap-3 pt-1">
                    <a href="{{ route('auth.google') }}"
                       class="inline-flex items-center gap-2.5 rounded-xl bg-white px-5 py-3 text-sm font-semibold text-stone-900 shadow-lg shadow-black/20 transition hover:-translate-y-0.5 hover:bg-stone-100">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17z"/>
                            <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24z"/>
                            <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14z"/>
                            <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96z"/>
                        </svg>
                        <span>Masuk dengan Google</span>
                    </a>
                    <a href="{{ route('login') }}"
                       class="inline-flex items-center gap-2 rounded-xl border border-emerald-400/40 bg-emerald-900/40 px-5 py-3 text-sm font-semibold text-white transition hover:border-emerald-300/60 hover:bg-emerald-800/70">
                        <span>Masuk dengan Email</span>
                    </a>
                </div>

                <div class="grid grid-cols-3 gap-3 border-t border-white/10 pt-6 text-xs">
                    <div>
                        <p class="text-lg font-bold text-white">4 Sentra</p>
                        <p class="text-emerald-200/80">Ambulu, Wuluhan, Kalisat, Mayang</p>
                    </div>
                    <div>
                        <p class="text-lg font-bold text-amber-300">GPS &amp; Poligon</p>
                        <p class="text-emerald-200/80">Peta plot lahan interaktif</p>
                    </div>
                    <div>
                        <p class="text-lg font-bold text-white">PDF &amp; Excel</p>
                        <p class="text-emerald-200/80">Nota grading &amp; rekap musim</p>
                    </div>
                </div>
            </div>

            <div class="space-y-3 rounded-2xl border border-white/15 bg-white/10 p-5 shadow-2xl backdrop-blur-md lg:col-span-5">
                {{-- Mini Preview Dashboard SiMbako --}}
                <div class="flex items-center justify-between border-b border-white/10 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="h-2.5 w-2.5 rounded-full bg-emerald-400"></span>
                        <span class="text-xs font-semibold text-white">Pratinjau Portal SiMbako</span>
                    </div>
                    <span class="rounded-full bg-amber-500/20 px-2.5 py-0.5 text-[10px] font-semibold text-amber-200">Live Sync</span>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div class="rounded-xl border border-white/10 bg-emerald-950/70 p-3">
                        <p class="text-[10px] text-emerald-300">Lahan Terpetakan</p>
                        <p class="mt-1 text-lg font-bold text-white">GPS + Poligon</p>
                        <span class="mt-1.5 inline-block rounded-full bg-emerald-500/20 px-2 py-0.5 text-[10px] font-medium text-emerald-200">LeafletJS</span>
                    </div>
                    <div class="rounded-xl border border-white/10 bg-emerald-950/70 p-3">
                        <p class="text-[10px] text-emerald-300">Jadwal Budidaya</p>
                        <p class="mt-1 text-lg font-bold text-amber-300">Otomatis</p>
                        <span class="mt-1.5 inline-block rounded-full bg-amber-500/20 px-2 py-0.5 text-[10px] font-medium text-amber-200">Bibit → Petik</span>
                    </div>
                </div>

                {{-- Mini Visualisasi Mutu Grade --}}
                <div class="rounded-xl border border-white/10 bg-emerald-950/70 p-3.5">
                    <div class="mb-2 flex items-center justify-between text-[11px]">
                        <span class="font-semibold text-white">Distribusi Mutu Sortasi</span>
                        <span class="text-emerald-300">Wrapper • Binder • Filler</span>
                    </div>
                    <div class="flex h-2.5 overflow-hidden rounded-full bg-emerald-900">
                        <div class="bg-emerald-400" style="width: 58%"></div>
                        <div class="bg-amber-400" style="width: 28%"></div>
                        <div class="bg-stone-400" style="width: 14%"></div>
                    </div>
                    <div class="mt-2.5 flex items-center justify-between text-[10px] text-emerald-100/90">
                        <span class="flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-emerald-400"></span>Grade A (58%)</span>
                        <span class="flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-amber-400"></span>Grade B (28%)</span>
                        <span class="flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-stone-400"></span>Grade C (14%)</span>
                    </div>
                </div>

                <div class="flex items-center justify-between rounded-xl border border-white/10 bg-emerald-950/70 px-3.5 py-2.5 text-xs">
                    <span class="text-emerald-100">Nota Setoran &amp; Rekap Musim</span>
                    <span class="rounded-lg bg-white/15 px-2 py-0.5 font-mono text-[10px] font-semibold text-amber-200">PDF &amp; XLSX</span>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Alur Kerja & Peran --}}
<section class="mx-auto max-w-6xl px-6 py-12 md:py-16">
    <div class="mb-8 flex flex-col justify-between gap-2 sm:flex-row sm:items-end">
        <div>
            <p class="text-xs font-semibold tracking-wider text-emerald-800 uppercase">Alur Kemitraan</p>
            <h2 class="mt-1 text-2xl font-bold tracking-tight text-stone-900">Dari Kebun Hingga Grading Gudang</h2>
        </div>
        <p class="text-sm text-stone-500">Ringkas, transparan, dan terpusat.</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            ['01', 'Plot Lahan GPS', 'Data petani & poligon lahan terverifikasi.', 'border-emerald-200 bg-emerald-50/60 text-emerald-800'],
            ['02', 'Jadwal Otomatis', 'Tahap pembibitan hingga petik terjadwal.', 'border-amber-200 bg-amber-50/60 text-amber-800'],
            ['03', 'Setoran Panen', 'Pencatatan daun kaki, tengah, dan pucuk.', 'border-emerald-200 bg-emerald-50/60 text-emerald-800'],
            ['04', 'Grading & Nota', 'Penilaian Grade A/B/C dengan PDF & Excel.', 'border-amber-200 bg-amber-50/60 text-amber-800'],
        ] as [$step, $title, $desc, $badgeClass])
            <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-xs transition hover:-translate-y-0.5 hover:border-emerald-300 hover:shadow-sm">
                <span class="inline-flex rounded-lg border px-2.5 py-1 font-mono text-xs font-bold {{ $badgeClass }}">{{ $step }}</span>
                <h3 class="mt-3 text-base font-bold text-stone-900">{{ $title }}</h3>
                <p class="mt-1.5 text-xs leading-relaxed text-stone-600">{{ $desc }}</p>
            </div>
        @endforeach
    </div>
</section>

<footer class="border-t border-stone-200 bg-white">
    <div class="mx-auto flex max-w-6xl flex-col items-start justify-between gap-2 px-6 py-6 text-xs text-stone-500 sm:flex-row sm:items-center">
        <div class="flex items-center gap-2">
            <img src="{{ asset('images/logo-simbako.png') }}" alt="Logo SiMbako" class="h-6 w-6 rounded-md object-contain">
            <span class="font-semibold text-stone-700">SiMbako</span>
            <span>— Tata Kelola Kemitraan Agribisnis Tembakau Kabupaten Jember</span>
        </div>
        <span>Ambulu • Wuluhan • Kalisat • Mayang</span>
    </div>
</footer>
</body>
</html>
