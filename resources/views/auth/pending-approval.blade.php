<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Akun — SiMbako</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-simbako.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-stone-100 bg-[radial-gradient(ellipse_at_top_left,_#d1fae5,_transparent_50%),radial-gradient(ellipse_at_bottom_right,_#fef3c7,_#f5f5f4_60%)] p-4 text-stone-800 antialiased">
<div class="w-full max-w-md overflow-hidden rounded-2xl border border-stone-200/90 bg-white shadow-xl shadow-stone-900/5">
    <div class="h-1.5 w-full {{ $user->status === 'ditolak' ? 'bg-gradient-to-r from-rose-600 to-amber-500' : 'bg-gradient-to-r from-amber-500 to-emerald-700' }}"></div>

    <div class="space-y-6 p-6 text-center md:p-8">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl ring-1 {{ $user->status === 'ditolak' ? 'bg-rose-50 text-rose-700 ring-rose-200' : 'bg-amber-50 text-amber-700 ring-amber-200' }}">
            @if ($user->status === 'ditolak')
                <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            @else
                <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            @endif
        </div>

        <div>
            <p class="text-[11px] font-semibold tracking-wider text-emerald-800 uppercase">SiMbako • Kemitraan Tembakau Jember</p>
            <h1 class="mt-2 text-xl font-bold text-stone-900">
                @if ($user->status === 'ditolak')
                    Pendaftaran Akun Ditolak
                @elseif ($user->status === 'nonaktif')
                    Akun Tidak Aktif
                @else
                    Akun Menunggu Verifikasi
                @endif
            </h1>
            <p class="mt-2 text-sm leading-relaxed text-stone-600">
                Halo <span class="font-semibold text-stone-900">{{ $user->name }}</span> (<span class="font-mono text-xs">{{ $user->email }}</span>).
                @if ($user->status === 'ditolak')
                    Mohon maaf, permohonan akses Anda belum dapat disetujui oleh pengelola gudang mitra.
                @elseif ($user->status === 'nonaktif')
                    Akun Anda sedang dinonaktifkan. Hubungi Admin Gudang atau Admin Operator untuk mengaktifkan kembali.
                @else
                    Akun Anda sudah tercatat, namun masih menunggu persetujuan Admin Gudang / Admin Operator atau penautan gudang mitra sebelum dapat mengakses data kemitraan.
                @endif
            </p>

            @if ($user->rejection_reason)
                <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-left text-xs text-rose-800">
                    <p class="font-semibold">Alasan Penolakan:</p>
                    <p class="mt-1">{{ $user->rejection_reason }}</p>
                </div>
            @endif
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-full rounded-xl bg-gradient-to-r from-emerald-800 to-emerald-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:from-emerald-700 hover:to-emerald-600">
                Keluar &amp; Kembali ke Login
            </button>
        </form>
    </div>
</div>
</body>
</html>
