<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Nota Panen {{ $harvest->note_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1f2937; }
        .header { border-bottom: 2px solid #065f46; padding-bottom: 10px; margin-bottom: 16px; }
        .title { font-size: 18px; font-weight: bold; color: #065f46; margin: 0; }
        .subtitle { font-size: 11px; color: #4b5563; margin-top: 4px; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .meta td { padding: 4px 6px; vertical-align: top; }
        .table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .table th, .table td { border: 1px solid #d1d5db; padding: 6px 8px; }
        .table th { background-color: #ecfdf5; text-align: left; font-size: 11px; }
        .right { text-align: right; }
        .summary { margin-top: 14px; padding: 10px; background: #f9fafb; border: 1px solid #e5e7eb; }
    </style>
</head>
<body>
    <div class="header">
        <p class="title">SiMbako — Nota Rekap Setoran &amp; Grading Panen</p>
        <p class="subtitle">
            {{ $harvest->field?->warehouse?->name ?? 'Gudang Mitra' }}
            @if ($harvest->field?->warehouse?->district)
                • Kec. {{ $harvest->field->warehouse->district->name }}, Kab. Jember
            @endif
        </p>
    </div>

    <table class="meta">
        <tr>
            <td width="50%">
                <strong>No. Nota:</strong> {{ $harvest->note_number }}<br>
                <strong>Tanggal Setor:</strong> {{ $harvest->harvest_date->format('d/m/Y') }}<br>
                <strong>Musim Tanam:</strong> {{ $harvest->season?->name ?? '-' }}<br>
                <strong>Tahap Petik:</strong> Daun {{ ucfirst($harvest->leaf_stage) }}
            </td>
            <td width="50%">
                <strong>Petani:</strong> {{ $harvest->field?->farmer?->full_name ?? '-' }} ({{ $harvest->field?->farmer?->code ?? '-' }})<br>
                <strong>NIK:</strong> {{ $harvest->field?->farmer?->masked_nik ?? '-' }}<br>
                <strong>Lahan:</strong> {{ $harvest->field?->name ?? '-' }} (Kec. {{ $harvest->field?->district?->name ?? '-' }})<br>
                <strong>Varietas:</strong> {{ $harvest->field?->variety?->name ?? '-' }}
            </td>
        </tr>
    </table>

    <table class="table">
        <thead>
            <tr>
                <th>No</th>
                <th>Kondisi</th>
                <th>Bagian Daun</th>
                <th>Grade</th>
                <th class="right">Kelembaban</th>
                <th class="right">Keutuhan</th>
                <th class="right">Bobot (kg)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($harvest->inspections as $i => $item)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ ucfirst($item->tobacco_condition) }}</td>
                    <td>{{ ucfirst($item->leaf_position) }}</td>
                    <td><strong>{{ $item->grade }}</strong></td>
                    <td class="right">{{ $item->moisture_pct !== null ? $item->moisture_pct.'%' : '-' }}</td>
                    <td class="right">{{ $item->leaf_integrity !== null ? $item->leaf_integrity.'%' : '-' }}</td>
                    <td class="right">{{ number_format((float) $item->weight_kg, 2, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align: center; color: #6b7280;">Belum ada hasil sortasi grading.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="summary">
        <strong>Bobot Bruto Setor:</strong> {{ number_format((float) $harvest->weight_kg, 2, ',', '.') }} kg &nbsp;|&nbsp;
        <strong>Total Bersih Sortasi:</strong> {{ number_format($harvest->sortedWeight(), 2, ',', '.') }} kg &nbsp;|&nbsp;
        <strong>Selisih / Susut:</strong> {{ number_format($harvest->weightVariance(), 2, ',', '.') }} kg
    </div>
</body>
</html>
