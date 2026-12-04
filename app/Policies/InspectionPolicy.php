<?php

namespace App\Policies;

use App\Models\Inspection;
use App\Models\User;

class InspectionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isRole('admin_operator', 'admin_gudang', 'petugas_lapangan', 'petani');
    }

    public function view(User $user, Inspection $inspection): bool
    {
        if ($user->isRole('admin_operator')) {
            return true;
        }

        if ($inspection->warehouse_id !== $user->warehouse_id) {
            return false;
        }

        if ($user->isRole('admin_gudang')) {
            return true;
        }

        if ($user->isRole('petugas_lapangan')) {
            $districtId = $user->fieldOfficer?->district_id;

            return $districtId !== null && $inspection->harvest?->field?->district_id === $districtId;
        }

        if ($user->isRole('petani')) {
            return $inspection->harvest?->field?->farmer_id === $user->farmer?->id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isRole('admin_gudang');
    }

    public function update(User $user, Inspection $inspection): bool
    {
        return $user->isRole('admin_gudang') && $inspection->warehouse_id === $user->warehouse_id;
    }

    public function delete(User $user, Inspection $inspection): bool
    {
        return $user->isRole('admin_gudang') && $inspection->warehouse_id === $user->warehouse_id;
    }
}
