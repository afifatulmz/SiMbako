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
            return true;
        }

        if ($user->isRole('admin_gudang')) {
            if ($target->status === 'menunggu_persetujuan' && $target->role !== 'admin_operator') {
                return true;
            }

            return $target->warehouse_id === $user->warehouse_id
                && in_array($target->role, ['petugas_lapangan', 'petani'], true);
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isRole('admin_operator', 'admin_gudang');
    }

    public function update(User $user, User $target): bool
    {
        if ($user->isRole('admin_operator')) {
            return $target->role !== 'admin_operator' || $target->id === $user->id;
        }

        if ($user->isRole('admin_gudang')) {
            if ($target->status === 'menunggu_persetujuan' && in_array($target->role, ['petugas_lapangan', 'petani'], true)) {
                return true;
            }

            return $target->warehouse_id === $user->warehouse_id
                && in_array($target->role, ['petugas_lapangan', 'petani'], true);
        }

        return false;
    }

    public function delete(User $user, User $target): bool
    {
        if ($target->id === $user->id) {
            return false;
        }

        if ($user->isRole('admin_operator')) {
            return $target->role !== 'admin_operator';
        }

        return $user->isRole('admin_gudang')
            && $target->warehouse_id === $user->warehouse_id
            && in_array($target->role, ['petugas_lapangan', 'petani'], true);
    }
}
