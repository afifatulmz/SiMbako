<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — SiMbako</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-neutral-100 p-4 antialiased">
<div class="w-full max-w-md space-y-6 rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm md:p-8">
    <div class="text-center">
        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-700 text-xl font-bold text-white">S</div>
        <h1 class="mt-3 text-xl font-bold text-neutral-900">Masuk ke SiMbako</h1>
        <p class="mt-1 text-sm text-neutral-500">Sistem Informasi Manajemen Kemitraan Tembakau Jember</p>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            {{ $errors->first() }}
        </div>
    @endif

    <a href="{{ route('auth.google') }}"
       class="flex w-full items-center justify-center gap-3 rounded-xl border border-neutral-300 bg-white px-4 py-3 text-sm font-semibold text-neutral-800 shadow-xs transition hover:bg-neutral-50">
        <svg class="h-5 w-5" viewBox="0 0 24 24">
            <path fill="#EA4335" d="M12 10.2v3.9h5.5c-.2 1.3-1.5 3.8-5.5 3.8-3.3 0-6-2.7-6-6s2.7-6 6-6c1.9 0 3.1.8 3.9 1.5l2.6-2.5C16.8 3.3 14.6 2.4 12 2.4 6.7 2.4 2.4 6.7 2.4 12s4.3 9.6 9.6 9.6c5.5 0 9.2-3.9 9.2-9.4 0-.6-.1-1.1-.2-1.6H12z"/>
        </svg>
        <span>Masuk dengan Google (OAuth 2.0)</span>
    </a>

    <div class="relative flex items-center py-1">
        <div class="grow border-t border-neutral-200"></div>
        <span class="mx-3 text-xs text-neutral-400">atau login email</span>
        <div class="grow border-t border-neutral-200"></div>
    </div>

    <form method="POST" action="{{ route('login.password') }}" class="space-y-4">
        @csrf
        <div>
            <label for="email" class="block text-xs font-medium text-neutral-700">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required
                   class="mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2.5 text-sm focus:border-emerald-600 focus:outline-none">
        </div>
        <div>
            <label for="password" class="block text-xs font-medium text-neutral-700">Kata Sandi</label>
            <input id="password" name="password" type="password" required
                   class="mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2.5 text-sm focus:border-emerald-600 focus:outline-none">
        </div>
        <button type="submit" class="w-full rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800">
            Masuk
        </button>
    </form>

    @if ($demoUsers->isNotEmpty())
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">
            <p class="text-xs font-semibold text-amber-900">Akses Cepat Uji Lokal (Development)</p>
            <div class="mt-2 grid grid-cols-2 gap-2">
                @foreach ($demoUsers as $demo)
                    <form method="POST" action="{{ route('login.demo') }}">
                        @csrf
                        <input type="hidden" name="user_id" value="{{ $demo->id }}">
                        <button type="submit" class="w-full rounded-lg border border-amber-300 bg-white px-2.5 py-1.5 text-left text-xs hover:bg-amber-100">
                            <span class="block truncate font-semibold text-neutral-800">{{ $demo->name }}</span>
                            <span class="block text-[10px] text-amber-800">{{ $demo->role }}</span>
                        </button>
                    </form>
                @endforeach
            </div>
        </div>
    @endif
</div>
</body>
</html>
