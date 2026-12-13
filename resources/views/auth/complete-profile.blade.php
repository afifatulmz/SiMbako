<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lengkapi Profil &amp; Pilih Gudang Mitra — SiMbako</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-simbako.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-linear-to-br from-emerald-100/70 via-stone-100 to-amber-100/60 p-4 text-stone-800 antialiased">
<div class="w-full max-w-xl overflow-hidden rounded-2xl border border-stone-200/90 bg-white shadow-xl shadow-stone-900/5">
    <div class="h-1.5 w-full bg-linear-to-r from-emerald-800 via-emerald-600 to-amber-500"></div>

    <div class="space-y-5 p-6 md:p-8">
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="text-[11px] font-semibold tracking-wider text-emerald-800 uppercase">SiMbako • Pendaftaran Petani Mitra</p>
                <h1 class="mt-1 text-xl font-bold text-stone-900">Lengkapi Profil &amp; Pilih Gudang Mitra</h1>
                <p class="mt-1 text-xs leading-relaxed text-stone-500">
                    Pilih gudang mitra tujuan agar pendaftaran Anda dapat diverifikasi langsung oleh Admin Gudang terkait.
                </p>
            </div>
            <img src="{{ asset('images/logo-simbako.png') }}" alt="Logo SiMbako" class="h-11 w-11 shrink-0 rounded-xl border border-stone-200 bg-white p-1">
        </div>

        <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-3 text-xs text-emerald-900">
            <p class="font-semibold">Akun Google Terhubung</p>
            <p class="mt-0.5 font-mono text-emerald-800">{{ $user->email }}</p>
        </div>

        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800">
                <p class="font-semibold">Periksa kembali data pendaftaran Anda:</p>
                <ul class="mt-1 list-disc pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('farmer.complete-profile.store') }}" class="space-y-4">
            @csrf

            <div>
                <label for="full_name" class="block text-xs font-semibold text-stone-700">Nama Lengkap</label>
                <input id="full_name" type="text" name="full_name" value="{{ old('full_name', $user->name) }}" required
                       class="mt-1 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm text-stone-800 focus:border-emerald-600 focus:outline-none">
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="warehouse_id" class="block text-xs font-semibold text-stone-700">Gudang Mitra Tujuan</label>
                    <select id="warehouse_id" name="warehouse_id" required
                            class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2.5 text-sm text-stone-800 focus:border-emerald-600 focus:outline-none">
                        <option value="">-- Pilih Gudang Mitra --</option>
                        @foreach ($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" @selected((int) old('warehouse_id') === $warehouse->id)>
                                {{ $warehouse->name }}@if ($warehouse->district) (Kec. {{ $warehouse->district->name }})@endif
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="district_id" class="block text-xs font-semibold text-stone-700">Kecamatan Domisili / Lahan</label>
                    <select id="district_id" name="district_id" required
                            class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2.5 text-sm text-stone-800 focus:border-emerald-600 focus:outline-none">
                        <option value="">-- Pilih Kecamatan --</option>
                        @foreach ($districts as $district)
                            <option value="{{ $district->id }}" @selected((int) old('district_id') === $district->id)>
                                {{ $district->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="nik" class="block text-xs font-semibold text-stone-700">NIK (16 Digit)</label>
                    <input id="nik" type="text" name="nik" value="{{ old('nik') }}" maxlength="16" inputmode="numeric" placeholder="3509xxxxxxxxxxxx" required
                           class="mt-1 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 font-mono text-sm text-stone-800 focus:border-emerald-600 focus:outline-none">
                </div>

                <div>
                    <label for="phone" class="block text-xs font-semibold text-stone-700">No. HP / WhatsApp</label>
                    <input id="phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="08xxxxxxxxxx" required
                           class="mt-1 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm text-stone-800 focus:border-emerald-600 focus:outline-none">
                </div>
            </div>

            <div>
                <label for="address" class="block text-xs font-semibold text-stone-700">Alamat Lengkap</label>
                <textarea id="address" name="address" rows="2" placeholder="Dusun, Desa/Kelurahan, RT/RW" required
                          class="mt-1 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm text-stone-800 focus:border-emerald-600 focus:outline-none">{{ old('address', $user->address) }}</textarea>
            </div>

            <button type="submit" class="w-full rounded-xl bg-linear-to-r from-emerald-800 to-emerald-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:from-emerald-700 hover:to-emerald-600">
                Simpan Profil &amp; Ajukan Verifikasi ke Admin Gudang
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="border-t border-stone-100 pt-3 text-center">
            @csrf
            <button type="submit" class="text-xs font-semibold text-stone-500 hover:text-rose-700 hover:underline">
                Keluar &amp; Ganti Akun Google
            </button>
        </form>
    </div>
</div>
</body>
</html>
