<?php

namespace App\Services;

use App\Models\GradeStandard;

class GradeRecommendationService
{
    /**
     * Recommend the highest matching grade (A, B, or C) for a warehouse and leaf position.
     */
    public function recommend(
        int $warehouseId,
        string $leafPosition,
        ?float $moisturePct,
        ?float $leafIntegrity,
    ): ?string {
        $standards = GradeStandard::withoutGlobalScopes()
            ->where('warehouse_id', $warehouseId)
            ->where('leaf_position', $leafPosition)
            ->where('is_active', true)
            ->orderBy('grade')
            ->get();

        foreach ($standards as $standard) {
            $minMoistureOk = $standard->min_moisture === null
                || ($moisturePct !== null && $moisturePct >= (float) $standard->min_moisture);
            $maxMoistureOk = $standard->max_moisture === null
                || ($moisturePct !== null && $moisturePct <= (float) $standard->max_moisture);
            $integrityOk = $standard->min_integrity === null
                || ($leafIntegrity !== null && $leafIntegrity >= (float) $standard->min_integrity);

            if ($minMoistureOk && $maxMoistureOk && $integrityOk) {
                return $standard->grade;
            }
        }

        return null;
    }
}
