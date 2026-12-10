<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — SiMbako</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-simbako.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-stone-100 bg-[radial-gradient(ellipse_at_top_left,_#d1fae5,_transparent_50%),radial-gradient(ellipse_at_bottom_right,_#fef3c7,_#f5f5f4_60%)] p-4 text-stone-800 antialiased">
<div class="w-full max-w-md overflow-hidden rounded-2xl border border-stone-200/90 bg-white shadow-xl shadow-stone-900/5">
    <div class="h-1.5 w-full bg-gradient-to-r from-emerald-800 via-emerald-600 to-amber-600"></div>

    <div class="space-y-6 p-6 md:p-8">
        <div class="text-center">
            <img src="{{ asset('images/logo-simbako.png') }}" alt="Logo SiMbako" class="mx-auto h-16 w-16 rounded-2xl border border-stone-100 bg-white object-contain p-1 shadow-sm">
            <h1 class="mt-3.5 text-2xl font-bold tracking-tight"><span class="text-emerald-800">Si</span><span class="text-amber-700">Mbako</span></h1>
            <p class="mt-1 text-sm font-medium text-emerald-800">Sistem Informasi Manajemen Kemitraan Tembakau Jember</p>
            <p class="mt-1 text-xs text-stone-500">Portal terintegrasi untuk Admin, Petugas Lapangan, dan Petani Mitra</p>
        </div>

        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <p class="font-semibold">Login tidak dapat dilanjutkan</p>
                <p class="mt-0.5 text-xs">{{ $errors->first() }}</p>
            </div>
        @endif

        @if (! $hasGoogleOAuth)
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
                <p class="font-semibold">Konfigurasi Google OAuth belum lengkap / belum valid</p>
                <p class="mt-0.5">Periksa <code class="font-mono">GOOGLE_CLIENT_ID</code> (format <code class="font-mono">angka-kode.apps.googleusercontent.com</code>) dan <code class="font-mono">GOOGLE_CLIENT_SECRET</code> di <code class="font-mono">.env</code>.</p>
            </div>
        @elseif (app()->environment('local'))
            @php
                $redirectUrl = (string) config('services.google.redirect');
                $redirectHost = parse_url($redirectUrl, PHP_URL_HOST);
                $redirectPort = parse_url($redirectUrl, PHP_URL_PORT);
                $expectedHttpHost = $redirectHost ? $redirectHost.($redirectPort ? ':'.$redirectPort : '') : null;
                $expectedOrigin = $expectedHttpHost ? (parse_url($redirectUrl, PHP_URL_SCHEME) ?: 'http').'://'.$expectedHttpHost : null;
            @endphp
            @if ($expectedHttpHost && request()->getHttpHost() !== $expectedHttpHost)
                <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
                    <p class="font-semibold">Host akses berbeda dari Redirect URI Google</p>
                    <p class="mt-0.5">
                        Anda mengakses melalui <code class="font-mono">{{ request()->getHttpHost() }}</code>, sedangkan callback Google mengarah ke <code class="font-mono">{{ $expectedHttpHost }}</code>.
                        Buka melalui <a href="{{ $expectedOrigin }}/login" class="font-semibold underline">{{ $expectedOrigin }}/login</a> agar session login Google valid.
                    </p>
                </div>
            @endif
        @endif

        <a href="{{ route('auth.google') }}"
           class="flex w-full items-center justify-center gap-3 rounded-xl border border-stone-300 bg-white px-4 py-3 text-sm font-semibold text-stone-800 shadow-xs transition hover:border-emerald-700 hover:bg-emerald-50/40">
            <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17z"/>
                <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24z"/>
                <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14z"/>
                <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96z"/>
            </svg>
            <span>Masuk dengan Google</span>
        </a>

        <div class="relative flex items-center py-0.5">
            <div class="grow border-t border-stone-200"></div>
            <span class="mx-3 text-[11px] font-medium tracking-wide text-stone-400 uppercase">atau masuk dengan email</span>
            <div class="grow border-t border-stone-200"></div>
        </div>

        <form method="POST" action="{{ route('login.password') }}" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-xs font-semibold text-stone-700">Email Terdaftar</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required placeholder="nama@simbako.id"
                       class="mt-1.5 w-full rounded-xl border border-stone-300 bg-stone-50/50 px-3.5 py-2.5 text-sm text-stone-800 transition focus:border-emerald-600 focus:bg-white focus:ring-2 focus:ring-emerald-600/20 focus:outline-none">
            </div>
            <div>
                <label for="password" class="block text-xs font-semibold text-stone-700">Kata Sandi</label>
                <input id="password" name="password" type="password" required placeholder="••••••••"
                       class="mt-1.5 w-full rounded-xl border border-stone-300 bg-stone-50/50 px-3.5 py-2.5 text-sm text-stone-800 transition focus:border-emerald-600 focus:bg-white focus:ring-2 focus:ring-emerald-600/20 focus:outline-none">
            </div>
            <button type="submit" class="w-full rounded-xl bg-gradient-to-r from-emerald-800 to-emerald-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:from-emerald-700 hover:to-emerald-600">
                Masuk ke Sistem
            </button>
        </form>

        @if (app()->environment('local') && $demoUsers->isNotEmpty())
            @php
                $roleTitles = [
                    'admin_operator' => 'Admin Operator',
                    'admin_gudang' => 'Admin Gudang',
                    'petugas_lapangan' => 'Petugas Lapangan',
                    'petani' => 'Petani Mitra',
                ];
            @endphp
            <div class="rounded-xl border border-amber-200/80 bg-amber-50/70 p-4">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-bold text-amber-900">Login Pengujian Lokal</p>
                    <span class="rounded-full bg-amber-600 px-2 py-0.5 text-[10px] font-semibold text-white">APP_ENV=local</span>
                </div>
                <p class="mt-1 text-[11px] text-amber-800">Masuk instan menggunakan akun seeder sesuai role tanpa kredensial Google Cloud:</p>
                <div class="mt-3 grid grid-cols-2 gap-2">
                    @foreach ($demoUsers as $demo)
                        <form method="POST" action="{{ route('login.demo') }}">
                            @csrf
                            <input type="hidden" name="user_id" value="{{ $demo->id }}">
                            <button type="submit" class="w-full rounded-xl border border-amber-300/80 bg-white px-3 py-2 text-left shadow-2xs transition hover:border-emerald-600 hover:bg-emerald-50">
                                <span class="block text-xs font-bold text-emerald-900">{{ $roleTitles[$demo->role] ?? $demo->role }}</span>
                                <span class="block font-mono text-[10px] text-amber-700">{{ $demo->role }}</span>
                                <span class="block truncate text-[11px] text-stone-500">{{ $demo->name }}</span>
                            </button>
                        </form>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="border-t border-stone-100 pt-3 text-center">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-stone-500 transition hover:text-emerald-800">
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Kembali ke Halaman Awal</span>
            </a>
        </div>
    </div>
</div>
</body>
</html>
