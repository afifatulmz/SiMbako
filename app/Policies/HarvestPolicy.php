<?php

namespace App\Policies;

use App\Models\Harvest;
use App\Models\User;

class HarvestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isRole('admin_operator', 'admin_gudang', 'petugas_lapangan', 'petani');
    }

    public function view(User $user, Harvest $harvest): bool
    {
        if ($user->isRole('admin_operator')) {
            return true;
        }

        if ($harvest->warehouse_id !== $user->warehouse_id) {
            return false;
        }

        if ($user->isRole('admin_gudang')) {
            return true;
        }

        if ($user->isRole('petugas_lapangan')) {
            $districtId = $user->fieldOfficer?->district_id;

            return $districtId !== null && $harvest->field?->district_id === $districtId;
        }

        if ($user->isRole('petani')) {
            return $harvest->field?->farmer_id === $user->farmer?->id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isRole('admin_gudang');
    }

    public function update(User $user, Harvest $harvest): bool
    {
        return $user->isRole('admin_gudang') && $harvest->warehouse_id === $user->warehouse_id;
    }

    public function delete(User $user, Harvest $harvest): bool
    {
        return $user->isRole('admin_gudang') && $harvest->warehouse_id === $user->warehouse_id;
    }
}
