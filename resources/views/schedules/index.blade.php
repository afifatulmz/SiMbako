@extends('layouts.app')

@section('title', 'Kalender Jadwal Tanam')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-neutral-900">Kalender Tanam &amp; Monitoring Kebun</h1>
        <p class="text-sm text-neutral-500">Pantau jadwal budidaya otomatis dari pembibitan hingga estimasi petik daun.</p>
    </div>

    <form method="GET" class="flex flex-wrap gap-3 rounded-2xl border border-neutral-200 bg-white p-4 shadow-xs">
        <select name="season_id" class="rounded-xl border border-neutral-300 px-3 py-2 text-sm">
            <option value="">Semua Musim</option>
            @foreach ($seasons as $season)
                <option value="{{ $season->id }}" @selected(request('season_id') == $season->id)>{{ $season->name }}</option>
            @endforeach
        </select>
        <select name="field_id" class="min-w-52 flex-1 rounded-xl border border-neutral-300 px-3 py-2 text-sm">
            <option value="">Semua Lahan Disetujui</option>
            @foreach ($fields as $field)
                <option value="{{ $field->id }}" @selected(request('field_id') == $field->id)>
                    {{ $field->name }} — {{ $field->farmer?->full_name }}
                </option>
            @endforeach
        </select>
        <button type="submit" class="rounded-xl bg-neutral-900 px-4 py-2 text-sm font-semibold text-white">Filter</button>
    </form>

    <div class="space-y-3">
        @forelse ($schedules as $schedule)
            @php $eff = $schedule->effectiveStatus(); @endphp
            <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border bg-white p-4 shadow-xs
                {{ $eff === 'terlambat' ? 'border-rose-300' : 'border-neutral-200' }}">
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-800">
                            {{ $schedule->sequence_order }}
                        </span>
                        <h2 class="font-semibold text-neutral-900">{{ $schedule->stage_name }}</h2>
                        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold
                            {{ $eff === 'selesai' ? 'bg-emerald-100 text-emerald-800' : ($eff === 'terlambat' ? 'bg-rose-100 text-rose-700' : 'bg-sky-100 text-sky-700') }}">
                            {{ $eff }}
                        </span>
                    </div>
                    <p class="text-xs text-neutral-500">
                        Lahan:
                        @if ($schedule->field && ! $schedule->field->trashed())
                            <a href="{{ route('fields.show', $schedule->field) }}" class="font-medium text-emerald-700 hover:underline">{{ $schedule->field->name }}</a>
                        @else
                            <x-relation-label :model="$schedule->field" />
                        @endif
                        (<x-relation-label :model="$schedule->field?->farmer" attribute="full_name" />) • Kec. <x-relation-label :model="$schedule->field?->district" /> • <x-relation-label :model="$schedule->field?->variety" attribute="code" />
                    </p>
                    <p class="text-xs text-neutral-600">
                        Target: <strong>{{ $schedule->planned_date->translatedFormat('d M Y') }}</strong>
                        @if ($schedule->actual_date)
                            • Realisasi: <strong class="text-emerald-700">{{ $schedule->actual_date->translatedFormat('d M Y') }}</strong>
                        @endif
                    </p>
                </div>

                @can('update', $schedule)
                    @if ($eff !== 'selesai')
                        <form method="POST" action="{{ route('schedules.update', $schedule) }}" class="flex flex-wrap items-center gap-2">
                            @csrf
                            @method('PATCH')
                            <input type="date" name="actual_date" value="{{ now()->toDateString() }}" required
                                   class="rounded-xl border border-neutral-300 px-3 py-1.5 text-xs">
                            <input type="text" name="notes" placeholder="Catatan lapangan"
                                   class="rounded-xl border border-neutral-300 px-3 py-1.5 text-xs">
                            <button type="submit" class="rounded-xl bg-emerald-700 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800">
                                Catat Selesai
                            </button>
                        </form>
                    @endif
                @endcan
            </div>
        @empty
            <div class="rounded-2xl border border-neutral-200 bg-white p-8 text-center text-sm text-neutral-400">
                Belum ada jadwal tanam. Setujui lahan dengan tanggal tanam terlebih dahulu.
            </div>
        @endforelse
    </div>
    {{ $schedules->links() }}
</div>
@endsection
