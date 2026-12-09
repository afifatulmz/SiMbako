<?php

namespace App\Services;

use App\Models\Field;
use App\Models\PlantingSchedule;
use Illuminate\Support\Collection;

class PlantingScheduleGenerator
{
    /**
     * Generate planting and harvest estimation stages based on planting_date and variety duration_days.
     *
     * @return Collection<int, PlantingSchedule>
     */
    public function generateForField(Field $field, bool $forceRegenerate = false): Collection
    {
        if (! $field->planting_date || $field->status !== 'disetujui') {
            return collect();
        }

        $preservedStages = collect();

        if ($field->plantingSchedules()->exists()) {
            if (! $forceRegenerate) {
                return $field->plantingSchedules()->get();
            }

            $preservedStages = $field->plantingSchedules()
                ->get()
                ->filter(static fn (PlantingSchedule $schedule): bool => $schedule->actual_date !== null || $schedule->status === 'selesai')
                ->keyBy('sequence_order');

            $field->plantingSchedules()->delete();
        }

        $durationDays = max(30, (int) ($field->variety?->duration_days ?? 90));
        $plantingDate = $field->planting_date->copy();

        $stages = [
            [
                'sequence_order' => 1,
                'stage_name' => 'Pembibitan / Pembenihan',
                'offset_days' => -35,
            ],
            [
                'sequence_order' => 2,
                'stage_name' => 'Pengolahan Tanah & Pembuatan Gulutan (Gulu)',
                'offset_days' => -14,
            ],
            [
                'sequence_order' => 3,
                'stage_name' => 'Penanaman Bibit',
                'offset_days' => 0,
            ],
            [
                'sequence_order' => 4,
                'stage_name' => 'Pemupukan & Perawatan (Wiwil)',
                'offset_days' => (int) round($durationDays * 0.30),
            ],
            [
                'sequence_order' => 5,
                'stage_name' => 'Estimasi Petik Daun Kaki',
                'offset_days' => (int) round($durationDays * 0.70),
            ],
            [
                'sequence_order' => 6,
                'stage_name' => 'Estimasi Petik Daun Tengah',
                'offset_days' => (int) round($durationDays * 0.85),
            ],
            [
                'sequence_order' => 7,
                'stage_name' => 'Estimasi Petik Daun Pucuk',
                'offset_days' => $durationDays,
            ],
        ];

        $created = collect();

        foreach ($stages as $stage) {
            $plannedDate = $plantingDate->copy()->addDays($stage['offset_days']);
            /** @var PlantingSchedule|null $existing */
            $existing = $preservedStages->get($stage['sequence_order']);

            $created->push(PlantingSchedule::create([
                'warehouse_id' => $field->warehouse_id,
                'field_id' => $field->id,
                'stage_name' => $stage['stage_name'],
                'sequence_order' => $stage['sequence_order'],
                'planned_date' => $plannedDate->toDateString(),
                'actual_date' => $existing?->actual_date?->toDateString(),
                'status' => $existing ? 'selesai' : 'dijadwalkan',
                'notes' => $existing?->notes,
            ]));
        }

        return $created;
    }
}
