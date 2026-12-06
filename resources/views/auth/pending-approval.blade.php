<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Akun — SiMbako</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-simbako.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-stone-100 bg-[radial-gradient(circle_at_top,_#ecfdf5,_#f5f5f4_60%)] p-4 text-stone-800 antialiased">
<div class="w-full max-w-md space-y-6 rounded-2xl border border-stone-200 bg-white p-6 text-center shadow-md md:p-8">
    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl {{ $user->status === 'ditolak' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700' }} text-2xl font-bold">
        {{ $user->status === 'ditolak' ? '✕' : '⏳' }}
    </div>

    <div>
        <p class="text-xs font-semibold tracking-wider text-emerald-800 uppercase">SiMbako • Kemitraan Tembakau Jember</p>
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
        <button type="submit" class="w-full rounded-xl bg-emerald-800 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700">
            Keluar &amp; Kembali ke Login
        </button>
    </form>
</div>
</body>
</html>
