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
<div class="bg-gradient-to-br from-emerald-950 via-emerald-900 to-emerald-800 text-white">
    <div class="mx-auto flex max-w-6xl flex-col px-6 py-8">
        <header class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/logo-simbako.png') }}" alt="Logo SiMbako" class="h-10 w-10 rounded-xl bg-white object-contain p-0.5 shadow-sm">
                <div>
                    <p class="font-bold tracking-tight">SiMbako</p>
                    <p class="text-xs text-emerald-200">Kemitraan Tembakau Kabupaten Jember</p>
                </div>
            </div>
            <a href="{{ route('login') }}" class="rounded-xl bg-white px-4 py-2 text-sm font-semibold text-emerald-900 shadow-sm transition hover:bg-stone-100">
                Masuk Portal
            </a>
        </header>

        <div class="my-12 grid gap-10 md:grid-cols-2 md:items-center">
            <div class="space-y-5">
                <span class="inline-flex items-center rounded-full border border-amber-400/40 bg-amber-600/20 px-3 py-1 text-xs font-semibold text-amber-200">
                    Besuki Na-Oogst • Casturi • TBN
                </span>
                <h1 class="text-3xl leading-tight font-bold md:text-4xl">
                    Sistem Informasi Manajemen Kemitraan Tembakau Jember
                </h1>
                <p class="text-sm leading-relaxed text-emerald-100 md:text-base">
                    Platform terpadu untuk pendataan petani mitra, pemetaan GPS lahan, penjadwalan budidaya otomatis, pencatatan petik panen, hingga transparansi grading mutu daun tembakau.
                </p>
                <div class="flex flex-wrap gap-3 pt-2">
                    <a href="{{ route('auth.google') }}"
                       class="inline-flex items-center gap-2.5 rounded-xl bg-white px-5 py-3 text-sm font-semibold text-stone-900 shadow-md transition hover:bg-stone-100">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17z"/>
                            <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24z"/>
                            <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14z"/>
                            <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96z"/>
                        </svg>
                        <span>Masuk dengan Google</span>
                    </a>
                    <a href="{{ route('login') }}"
                       class="inline-flex items-center rounded-xl border border-emerald-400/50 px-5 py-3 text-sm font-semibold text-white transition hover:bg-emerald-800">
                        Masuk dengan Email
                    </a>
                </div>
            </div>

            <div class="grid gap-3 rounded-2xl border border-emerald-700/60 bg-emerald-950/50 p-6 text-sm shadow-lg">
                <div class="rounded-xl border border-emerald-800/70 bg-emerald-900/50 p-4">
                    <p class="font-semibold text-amber-300">Pemetaan &amp; Verifikasi Lahan</p>
                    <p class="mt-1 text-xs text-emerald-100/85">Koordinat GPS, batas area poligon LeafletJS, dan dokumentasi foto kebun di sentra Ambulu, Wuluhan, Kalisat, dan Mayang.</p>
                </div>
                <div class="rounded-xl border border-emerald-800/70 bg-emerald-900/50 p-4">
                    <p class="font-semibold text-amber-300">Kalender Tanam Otomatis</p>
                    <p class="mt-1 text-xs text-emerald-100/85">Estimasi pembibitan, gulutan, perawatan wiwil, hingga jadwal petik daun kaki, tengah, dan pucuk.</p>
                </div>
                <div class="rounded-xl border border-emerald-800/70 bg-emerald-900/50 p-4">
                    <p class="font-semibold text-amber-300">Transparansi Grading &amp; Nota PDF</p>
                    <p class="mt-1 text-xs text-emerald-100/85">Sortasi multi-item Wrapper, Binder, Filler Grade A/B/C lengkap dengan cetak nota PDF dan ekspor Excel.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<footer class="mx-auto max-w-6xl px-6 py-6 text-xs text-stone-500">
    SiMbako — Tata Kelola Kemitraan Agribisnis Tembakau Kabupaten Jember
</footer>
</body>
</html>
