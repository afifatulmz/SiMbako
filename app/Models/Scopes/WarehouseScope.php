<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

class WarehouseScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $user = Auth::user();

        // Admin Operator dan proses tanpa login (seeder, artisan) tidak difilter
        if (! $user || $user->role === 'admin_operator') {
            return;
        }

        $builder->where($model->qualifyColumn('warehouse_id'), $user->warehouse_id);
    }
}
