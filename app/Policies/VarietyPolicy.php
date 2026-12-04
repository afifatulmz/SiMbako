<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Variety;

class VarietyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isRole('admin_operator', 'admin_gudang', 'petugas_lapangan', 'petani');
    }

    public function view(User $user, Variety $variety): bool
    {
        if ($user->isRole('admin_operator')) {
            return true;
        }

        return $variety->warehouse_id === $user->warehouse_id;
    }

    public function create(User $user): bool
    {
        return $user->isRole('admin_gudang');
    }

    public function update(User $user, Variety $variety): bool
    {
        return $user->isRole('admin_gudang') && $variety->warehouse_id === $user->warehouse_id;
    }

    public function delete(User $user, Variety $variety): bool
    {
        return $user->isRole('admin_gudang') && $variety->warehouse_id === $user->warehouse_id;
    }
}
