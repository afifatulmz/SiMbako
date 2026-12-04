<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menunggu Verifikasi — SiMbako</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-neutral-100 p-4 antialiased">
<div class="w-full max-w-md space-y-5 rounded-2xl border border-neutral-200 bg-white p-6 text-center shadow-sm md:p-8">
    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full {{ $user->status === 'ditolak' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700' }} text-xl font-bold">
        !
    </div>
    <div>
        <h1 class="text-xl font-bold text-neutral-900">
            @if ($user->status === 'ditolak')
                Pendaftaran Akun Ditolak
            @elseif ($user->status === 'nonaktif')
                Akun Tidak Aktif
            @else
                Akun Menunggu Verifikasi
            @endif
        </h1>
        <p class="mt-2 text-sm text-neutral-600">
            Halo <span class="font-semibold">{{ $user->name }}</span> ({{ $user->email }}).
            @if ($user->status === 'ditolak')
                Mohon maaf, pendaftaran akun Anda belum disetujui.
            @elseif ($user->status === 'nonaktif')
                Akun Anda saat ini dinonaktifkan. Silakan hubungi Admin Gudang atau Admin Operator.
            @else
                Akun Anda belum tertaut ke gudang mitra atau masih menunggu persetujuan Admin Gudang / Admin Operator.
            @endif
        </p>
        @if ($user->rejection_reason)
            <div class="mt-3 rounded-xl border border-rose-200 bg-rose-50 p-3 text-left text-xs text-rose-800">
                <span class="font-semibold">Alasan:</span> {{ $user->rejection_reason }}
            </div>
        @endif
    </div>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="w-full rounded-xl bg-neutral-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-neutral-800">
            Keluar
        </button>
    </form>
</div>
</body>
</html>
