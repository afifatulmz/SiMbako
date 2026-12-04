<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SiMbako — Sistem Informasi Manajemen Kemitraan Tembakau Jember</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gradient-to-br from-emerald-950 via-emerald-900 to-teal-900 text-white antialiased">
<div class="mx-auto flex min-h-screen max-w-5xl flex-col justify-between px-6 py-8">
    <header class="flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-500 text-lg font-bold text-emerald-950">S</div>
            <div>
                <p class="font-bold tracking-tight">SiMbako</p>
                <p class="text-xs text-emerald-200">Kemitraan Tembakau Kabupaten Jember</p>
            </div>
        </div>
        <a href="{{ route('login') }}" class="rounded-xl bg-white px-4 py-2 text-sm font-semibold text-emerald-950 shadow-sm hover:bg-emerald-50">
            Masuk
        </a>
    </header>

    <main class="my-12 grid gap-10 md:grid-cols-2 md:items-center">
        <div class="space-y-5">
            <span class="inline-block rounded-full bg-emerald-800/80 px-3 py-1 text-xs font-medium text-emerald-200">
                Besuki Na-Oogst • Casturi • TBN
            </span>
            <h1 class="text-3xl leading-tight font-bold md:text-4xl">
                Tata Kelola Kemitraan Tembakau Lokal yang Transparan &amp; Terpusat
            </h1>
            <p class="text-sm leading-relaxed text-emerald-100 md:text-base">
                Integrasi pendataan petani mitra, pemetaan GPS plot lahan, jadwal budidaya otomatis, pencatatan petik panen, hingga transparansi hasil grading mutu daun tembakau.
            </p>
            <div class="flex flex-wrap gap-3 pt-2">
                <a href="{{ route('auth.google') }}"
                   class="inline-flex items-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-semibold text-neutral-900 shadow-lg hover:bg-emerald-50">
                    Masuk dengan Google
                </a>
                <a href="{{ route('login') }}"
                   class="inline-flex items-center rounded-xl border border-emerald-400/50 px-5 py-3 text-sm font-semibold text-white hover:bg-emerald-800/60">
                    Halaman Login
                </a>
            </div>
        </div>

        <div class="grid gap-3 rounded-2xl border border-emerald-700/60 bg-emerald-900/50 p-6 text-sm">
            <div class="rounded-xl bg-emerald-950/60 p-4">
                <p class="font-semibold text-emerald-200">Pemetaan &amp; Verifikasi Lahan</p>
                <p class="mt-1 text-xs text-emerald-100/80">Koordinat GPS, batas area poligon LeafletJS, dan dokumentasi foto kebun di 4 kecamatan sentra Jember.</p>
            </div>
            <div class="rounded-xl bg-emerald-950/60 p-4">
                <p class="font-semibold text-emerald-200">Kalender Tanam Otomatis</p>
                <p class="mt-1 text-xs text-emerald-100/80">Estimasi pembibitan, gulutan, perawatan wiwil, hingga petik daun kaki, tengah, dan pucuk.</p>
            </div>
            <div class="rounded-xl bg-emerald-950/60 p-4">
                <p class="font-semibold text-emerald-200">Transparansi Grading &amp; Nota PDF</p>
                <p class="mt-1 text-xs text-emerald-100/80">Sortasi multi-item Wrapper, Binder, Filler Grade A/B/C dengan cetak nota PDF dan rekap Excel.</p>
            </div>
        </div>
    </main>

    <footer class="border-t border-emerald-800/70 pt-6 text-xs text-emerald-300">
        SiMbako — Kabupaten Jember (Ambulu, Wuluhan, Kalisat, Mayang)
    </footer>
</div>
</body>
</html>
