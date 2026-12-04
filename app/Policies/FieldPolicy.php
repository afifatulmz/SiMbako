<?php

namespace App\Policies;

use App\Models\Field;
use App\Models\User;

class FieldPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isRole('admin_operator', 'admin_gudang', 'petugas_lapangan', 'petani');
    }

    public function view(User $user, Field $field): bool
    {
        if ($user->isRole('admin_operator')) {
            return true;
        }

        if ($field->warehouse_id !== $user->warehouse_id) {
            return false;
        }

        if ($user->isRole('admin_gudang')) {
            return true;
        }

        if ($user->isRole('petugas_lapangan')) {
            $districtId = $user->fieldOfficer?->district_id;

            return $districtId !== null && $field->district_id === $districtId;
        }

        if ($user->isRole('petani')) {
            return $field->farmer_id === $user->farmer?->id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isRole('admin_gudang', 'petugas_lapangan');
    }

    public function update(User $user, Field $field): bool
    {
        if ($field->warehouse_id !== $user->warehouse_id) {
            return false;
        }

        if ($user->isRole('admin_gudang')) {
            return true;
        }

        if ($user->isRole('petugas_lapangan')) {
            $districtId = $user->fieldOfficer?->district_id;

            return $districtId !== null && $field->district_id === $districtId;
        }

        return false;
    }

    public function verify(User $user, Field $field): bool
    {
        return $user->isRole('admin_gudang') && $field->warehouse_id === $user->warehouse_id;
    }

    public function delete(User $user, Field $field): bool
    {
        return $user->isRole('admin_gudang') && $field->warehouse_id === $user->warehouse_id;
    }
}
