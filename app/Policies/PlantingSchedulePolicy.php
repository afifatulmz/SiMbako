<?php

namespace App\Policies;

use App\Models\PlantingSchedule;
use App\Models\User;

class PlantingSchedulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isRole('admin_operator', 'admin_gudang', 'petugas_lapangan', 'petani');
    }

    public function view(User $user, PlantingSchedule $plantingSchedule): bool
    {
        if ($user->isRole('admin_operator')) {
            return true;
        }

        if ($plantingSchedule->warehouse_id !== $user->warehouse_id) {
            return false;
        }

        if ($user->isRole('admin_gudang')) {
            return true;
        }

        if ($user->isRole('petugas_lapangan')) {
            $districtId = $user->fieldOfficer?->district_id;

            return $districtId !== null && $plantingSchedule->field?->district_id === $districtId;
        }

        if ($user->isRole('petani')) {
            return $plantingSchedule->field?->farmer_id === $user->farmer?->id;
        }

        return false;
    }

    public function update(User $user, PlantingSchedule $plantingSchedule): bool
    {
        if ($plantingSchedule->warehouse_id !== $user->warehouse_id) {
            return false;
        }

        if ($user->isRole('admin_gudang')) {
            return true;
        }

        if ($user->isRole('petugas_lapangan')) {
            $districtId = $user->fieldOfficer?->district_id;

            return $districtId !== null && $plantingSchedule->field?->district_id === $districtId;
        }

        return false;
    }
}
