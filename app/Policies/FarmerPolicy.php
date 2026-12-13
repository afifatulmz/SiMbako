<?php

namespace App\Policies;

use App\Models\Farmer;
use App\Models\User;

class FarmerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isRole('admin_operator', 'admin_gudang', 'petugas_lapangan', 'petani');
    }

    public function view(User $user, Farmer $farmer): bool
    {
        if ($user->isRole('admin_operator')) {
            return true;
        }

        if ($farmer->warehouse_id !== $user->warehouse_id) {
            return false;
        }

        if ($user->isRole('admin_gudang')) {
            return true;
        }

        if ($user->isRole('petugas_lapangan')) {
            $districtId = $user->fieldOfficer?->district_id;

            return $districtId !== null && $farmer->district_id === $districtId;
        }

        if ($user->isRole('petani')) {
            return $farmer->user_id === $user->id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isRole('petugas_lapangan');
    }

    public function update(User $user, Farmer $farmer): bool
    {
        if ($farmer->warehouse_id !== $user->warehouse_id) {
            return false;
        }

        if ($user->isRole('admin_gudang')) {
            return true;
        }

        if ($user->isRole('petugas_lapangan')) {
            $districtId = $user->fieldOfficer?->district_id;

            return $districtId !== null && $farmer->district_id === $districtId;
        }

        return false;
    }

    public function approve(User $user, Farmer $farmer): bool
    {
        return $user->isRole('admin_gudang')
            && $user->warehouse_id !== null
            && $farmer->warehouse_id === $user->warehouse_id;
    }

    public function delete(User $user, Farmer $farmer): bool
    {
        return $user->isRole('admin_gudang') && $farmer->warehouse_id === $user->warehouse_id;
    }
}
