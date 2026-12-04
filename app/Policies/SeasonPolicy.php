<?php

namespace App\Policies;

use App\Models\Season;
use App\Models\User;

class SeasonPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isRole('admin_operator', 'admin_gudang', 'petugas_lapangan', 'petani');
    }

    public function view(User $user, Season $season): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->isRole('admin_operator');
    }

    public function update(User $user, Season $season): bool
    {
        return $user->isRole('admin_operator');
    }

    public function delete(User $user, Season $season): bool
    {
        return $user->isRole('admin_operator');
    }
}
