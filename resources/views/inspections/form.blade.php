@extends('layouts.app')

@section('title', 'Input Grading Multi-Item')

@section('content')
<div class="mx-auto max-w-5xl space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-neutral-900">Input Inspeksi &amp; Grading Multi-Item</h1>
        <p class="text-sm text-neutral-500">Satu nota setoran dapat dipecah menjadi beberapa baris grade. Sistem otomatis memberi rekomendasi grade sesuai standar gudang.</p>
    </div>

    <form method="POST" action="{{ route('inspections.store') }}" enctype="multipart/form-data" class="space-y-5">
        @csrf

        <div class="grid gap-4 rounded-2xl border border-neutral-200 bg-white p-5 shadow-xs md:grid-cols-2">
            <div>
                <label class="block text-xs font-medium text-neutral-700">Nota Setoran Panen</label>
                <select name="harvest_id" required class="mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm">
                    @foreach ($harvests as $h)
                        <option value="{{ $h->id }}" @selected(old('harvest_id', $selectedHarvest?->id) == $h->id)>
                            {{ $h->note_number }} — {{ $h->field?->farmer?->full_name }} (Bruto: {{ number_format((float) $h->weight_kg, 2) }} kg, Sisa: {{ number_format($h->weightVariance(), 2) }} kg)
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-neutral-700">Waktu Inspeksi</label>
                <input type="datetime-local" name="inspected_at" value="{{ old('inspected_at', now()->format('Y-m-d\TH:i')) }}" required
                       class="mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm">
            </div>
        </div>

        @php
            $oldItems = old('items');
            if (! is_array($oldItems) || empty($oldItems)) {
                $oldItems = [[]];
            }
            $oldItems = array_values($oldItems);
        @endphp

        <div id="items-container" class="space-y-4">
            @foreach ($oldItems as $idx => $oldItem)
                <div class="item-row space-y-3 rounded-2xl border border-neutral-200 bg-white p-5 shadow-xs" data-index="{{ $idx }}">
                    <div class="flex items-center justify-between">
                        <h2 class="font-semibold text-neutral-900">Item Sortasi #{{ $idx + 1 }}</h2>
                        <span class="rec-badge rounded-full bg-neutral-100 px-3 py-1 text-xs font-semibold text-neutral-600">Rekomendasi: —</span>
                    </div>

                    <div class="grid gap-3 md:grid-cols-4">
                        <div>
                            <label class="block text-xs font-medium text-neutral-700">Kondisi</label>
                            <select name="items[{{ $idx }}][tobacco_condition]" required class="mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm">
                                <option value="kering" @selected(($oldItem['tobacco_condition'] ?? 'kering') === 'kering')>Kering</option>
                                <option value="basah" @selected(($oldItem['tobacco_condition'] ?? '') === 'basah')>Basah</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-neutral-700">Bagian Daun</label>
                            <select name="items[{{ $idx }}][leaf_position]" required class="inp-pos mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm">
                                <option value="wrapper" @selected(($oldItem['leaf_position'] ?? 'wrapper') === 'wrapper')>Wrapper</option>
                                <option value="binder" @selected(($oldItem['leaf_position'] ?? '') === 'binder')>Binder</option>
                                <option value="filler" @selected(($oldItem['leaf_position'] ?? '') === 'filler')>Filler</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-neutral-700">Kelembaban (%)</label>
                            <input type="number" step="0.01" name="items[{{ $idx }}][moisture_pct]" value="{{ $oldItem['moisture_pct'] ?? '' }}" placeholder="16.5" class="inp-moisture mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-neutral-700">Keutuhan Daun (%)</label>
                            <input type="number" step="0.01" name="items[{{ $idx }}][leaf_integrity]" value="{{ $oldItem['leaf_integrity'] ?? '' }}" placeholder="92" class="inp-integrity mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm">
                        </div>
                    </div>

                    <div class="grid gap-3 md:grid-cols-4">
                        <div>
                            <label class="block text-xs font-medium text-neutral-700">Grade Mutu</label>
                            <select name="items[{{ $idx }}][grade]" class="inp-grade mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm">
                                <option value="auto" @selected(($oldItem['grade'] ?? 'auto') === 'auto')>Otomatis sesuai standar</option>
                                <option value="A" @selected(($oldItem['grade'] ?? '') === 'A')>Grade A</option>
                                <option value="B" @selected(($oldItem['grade'] ?? '') === 'B')>Grade B</option>
                                <option value="C" @selected(($oldItem['grade'] ?? '') === 'C')>Grade C</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-neutral-700">Bobot Bersih (kg)</label>
                            <input type="number" step="0.01" min="0.1" name="items[{{ $idx }}][weight_kg]" value="{{ $oldItem['weight_kg'] ?? '' }}" required class="mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-neutral-700">Warna Daun</label>
                            <input type="text" name="items[{{ $idx }}][color]" value="{{ $oldItem['color'] ?? '' }}" placeholder="Coklat keemasan" class="mt-1 w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-neutral-700">Foto Sampel (.jpg/.png, max 5MB)</label>
                            <input type="file" name="items[{{ $idx }}][photo]" accept=".jpg,.jpeg,.png,image/jpeg,image/png" class="mt-1 w-full rounded-xl border border-neutral-300 px-3 py-1.5 text-xs">
                        </div>
                    </div>

                    <div>
                        <input type="text" name="items[{{ $idx }}][notes]" value="{{ $oldItem['notes'] ?? '' }}" placeholder="Catatan tambahan item (opsional)" class="w-full rounded-xl border border-neutral-300 px-3 py-2 text-xs">
                    </div>
                </div>
            @endforeach
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <button type="button" id="btn-add-row" class="rounded-xl border border-emerald-700 bg-white px-4 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-50">
                + Tambah Baris Grade
            </button>

            <div class="flex gap-3">
                <a href="{{ route('inspections.index') }}" class="rounded-xl border border-neutral-300 px-4 py-2 text-sm font-medium text-neutral-700">Batal</a>
                <button type="submit" class="rounded-xl bg-emerald-700 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Simpan Semua Item</button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const standards = @json($gradeStandards);
    const container = document.getElementById('items-container');
    let rowCount = {{ count($oldItems) }};

    function recommendForRow(row) {
        const pos = row.querySelector('.inp-pos').value;
        const moistVal = row.querySelector('.inp-moisture').value;
        const intVal = row.querySelector('.inp-integrity').value;
        const badge = row.querySelector('.rec-badge');
        const gradeSelect = row.querySelector('.inp-grade');

        const moist = moistVal === '' ? null : parseFloat(moistVal);
        const integ = intVal === '' ? null : parseFloat(intVal);

        const matches = standards
            .filter(s => s.leaf_position === pos)
            .sort((a, b) => a.grade.localeCompare(b.grade));

        let recommended = null;
        for (const std of matches) {
            const minOk = std.min_moisture === null || (moist !== null && moist >= parseFloat(std.min_moisture));
            const maxOk = std.max_moisture === null || (moist !== null && moist <= parseFloat(std.max_moisture));
            const intOk = std.min_integrity === null || (integ !== null && integ >= parseFloat(std.min_integrity));
            if (minOk && maxOk && intOk) {
                recommended = std.grade;
                break;
            }
        }

        badge.textContent = recommended ? `Rekomendasi: Grade ${recommended}` : 'Rekomendasi: —';
        badge.className = 'rec-badge rounded-full px-3 py-1 text-xs font-semibold ' +
            (recommended === 'A' ? 'bg-emerald-100 text-emerald-800' :
             recommended === 'B' ? 'bg-sky-100 text-sky-800' :
             recommended === 'C' ? 'bg-amber-100 text-amber-800' : 'bg-neutral-100 text-neutral-600');

        if (recommended && gradeSelect.value === 'auto') {
            badge.textContent += ' (otomatis)';
        }
    }

    function bindRow(row) {
        row.querySelectorAll('.inp-pos, .inp-moisture, .inp-integrity, .inp-grade').forEach(el => {
            el.addEventListener('input', () => recommendForRow(row));
            el.addEventListener('change', () => recommendForRow(row));
        });
    }

    container.querySelectorAll('.item-row').forEach(row => {
        bindRow(row);
        recommendForRow(row);
    });

    document.getElementById('btn-add-row').addEventListener('click', () => {
        const template = container.querySelector('.item-row').cloneNode(true);
        const idx = rowCount++;
        template.dataset.index = idx;
        template.querySelector('h2').textContent = `Item Sortasi #${idx + 1}`;
        template.querySelectorAll('input, select').forEach(el => {
            if (el.name) {
                el.name = el.name.replace(/\[\d+\]/, `[${idx}]`);
            }
            if (el.tagName === 'INPUT') {
                el.value = '';
            } else if (el.tagName === 'SELECT') {
                el.selectedIndex = 0;
            }
        });
        const badge = template.querySelector('.rec-badge');
        badge.textContent = 'Rekomendasi: —';
        badge.className = 'rec-badge rounded-full bg-neutral-100 px-3 py-1 text-xs font-semibold text-neutral-600';
        container.appendChild(template);
        bindRow(template);
    });
});
</script>
@endpush
