@if (auth()->user()?->isRole('admin_operator'))
    @php
        $masterTabs = [
            ['Master Kecamatan', 'districts.index', 'districts.*'],
            ['Master Gudang', 'warehouses.index', 'warehouses.*'],
            ['Musim Tanam', 'seasons.index', 'seasons.*'],
            ['Manajemen Akun', 'users.index', 'users.*'],
        ];
    @endphp
    <nav aria-label="Navigasi Cepat Master Global" class="flex flex-wrap items-center gap-2 rounded-2xl border border-stone-200 bg-white p-2 shadow-xs">
        @foreach ($masterTabs as [$label, $routeName, $pattern])
            @php $isActive = request()->routeIs($pattern); @endphp
            <a href="{{ route($routeName) }}"
               class="inline-flex items-center rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $isActive ? 'bg-emerald-800 text-white shadow-xs' : 'text-stone-600 hover:bg-stone-100 hover:text-stone-900' }}">
                {{ $label }}
            </a>
        @endforeach
    </nav>
@endif
