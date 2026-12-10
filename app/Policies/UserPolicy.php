<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isRole('admin_operator', 'admin_gudang');
    }

    public function view(User $user, User $target): bool
    {
        if ($user->isRole('admin_operator')) {
            return $target->role === 'admin_gudang' || $target->status === 'menunggu_persetujuan';
        }

        if ($user->isRole('admin_gudang')) {
            return $target->warehouse_id === $user->warehouse_id
                && $target->role === 'petugas_lapangan';
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isRole('admin_operator', 'admin_gudang');
    }

    public function update(User $user, User $target): bool
    {
        if ($target->id === $user->id) {
            return false;
        }

        if ($user->isRole('admin_operator')) {
            return $target->role === 'admin_gudang' || $target->status === 'menunggu_persetujuan';
        }

        if ($user->isRole('admin_gudang')) {
            return $target->warehouse_id === $user->warehouse_id
                && $target->role === 'petugas_lapangan';
        }

        return false;
    }

    public function delete(User $user, User $target): bool
    {
        if ($target->id === $user->id) {
            return false;
        }

        if ($user->isRole('admin_operator')) {
            return $target->role === 'admin_gudang';
        }

        return $user->isRole('admin_gudang')
            && $target->warehouse_id === $user->warehouse_id
            && $target->role === 'petugas_lapangan';
    }
}
