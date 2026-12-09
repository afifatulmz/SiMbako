<?php

namespace App\Exports;

use App\Models\Harvest;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SupplyRecapExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
{
    public function __construct(
        public User $user,
        public ?int $seasonId = null,
        public ?int $districtId = null,
        public ?int $warehouseId = null,
    ) {}

    public function collection(): Collection
    {
        return Harvest::with([
            'field.district',
            'field.farmer',
            'field.variety',
            'field.warehouse',
            'season',
            'inspections',
        ])
            ->forUser($this->user)
            ->when($this->seasonId, fn ($q) => $q->where('season_id', $this->seasonId))
            ->when($this->districtId, fn ($q) => $q->whereHas('field', fn ($fq) => $fq->withTrashed()->where('district_id', $this->districtId)))
            ->when($this->warehouseId && $this->user->isRole('admin_operator'), fn ($q) => $q->where('warehouse_id', $this->warehouseId))
            ->orderByDesc('harvest_date')
            ->get();
    }

    public function headings(): array
    {
        return [
            'No. Nota',
            'Tanggal Panen',
            'Gudang',
            'Kecamatan',
            'Musim Tanam',
            'Petani',
            'Kode Petani',
            'Lahan',
            'Varietas',
            'Tahap Petik',
            'Bobot Bruto (kg)',
            'Total Bersih Sortasi (kg)',
            'Grade A (kg)',
            'Grade B (kg)',
            'Grade C (kg)',
        ];
    }

    /**
     * @param  Harvest  $row
     */
    public function map(mixed $row): array
    {
        $gradeA = (float) $row->inspections->where('grade', 'A')->sum('weight_kg');
        $gradeB = (float) $row->inspections->where('grade', 'B')->sum('weight_kg');
        $gradeC = (float) $row->inspections->where('grade', 'C')->sum('weight_kg');

        return [
            $row->note_number,
            $row->harvest_date?->format('Y-m-d') ?? '-',
            $this->labelWithTrashed($row->field?->warehouse ?? $row->warehouse, 'name'),
            $this->labelWithTrashed($row->field?->district, 'name'),
            $this->labelWithTrashed($row->season, 'name'),
            $this->labelWithTrashed($row->field?->farmer, 'full_name'),
            $row->field?->farmer?->code ?? '-',
            $this->labelWithTrashed($row->field, 'name'),
            $this->labelWithTrashed($row->field?->variety, 'name'),
            ucfirst((string) $row->leaf_stage),
            (float) $row->weight_kg,
            $row->sortedWeight(),
            $gradeA,
            $gradeB,
            $gradeC,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }

    private function labelWithTrashed(?Model $model, string $attribute): string
    {
        if (! $model) {
            return '-';
        }

        $value = (string) ($model->getAttribute($attribute) ?? '-');

        if (method_exists($model, 'trashed') && $model->trashed()) {
            return $value.' (Nonaktif)';
        }

        return $value;
    }
}
