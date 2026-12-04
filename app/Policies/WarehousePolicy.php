<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Warehouse;

class WarehousePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isRole('admin_operator');
    }

    public function view(User $user, Warehouse $warehouse): bool
    {
        return $user->isRole('admin_operator');
    }

    public function create(User $user): bool
    {
        return $user->isRole('admin_operator');
    }

    public function update(User $user, Warehouse $warehouse): bool
    {
        return $user->isRole('admin_operator');
    }

    public function delete(User $user, Warehouse $warehouse): bool
    {
        return $user->isRole('admin_operator');
    }
}
