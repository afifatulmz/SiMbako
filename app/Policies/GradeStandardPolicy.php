<?php

namespace App\Policies;

use App\Models\GradeStandard;
use App\Models\User;

class GradeStandardPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isRole('admin_operator', 'admin_gudang', 'petugas_lapangan', 'petani');
    }

    public function view(User $user, GradeStandard $gradeStandard): bool
    {
        if ($user->isRole('admin_operator')) {
            return true;
        }

        return $gradeStandard->warehouse_id === $user->warehouse_id;
    }

    public function create(User $user): bool
    {
        return $user->isRole('admin_gudang');
    }

    public function update(User $user, GradeStandard $gradeStandard): bool
    {
        return $user->isRole('admin_gudang') && $gradeStandard->warehouse_id === $user->warehouse_id;
    }

    public function delete(User $user, GradeStandard $gradeStandard): bool
    {
        return $user->isRole('admin_gudang') && $gradeStandard->warehouse_id === $user->warehouse_id;
    }
}
