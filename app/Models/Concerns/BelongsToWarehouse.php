<?php

namespace App\Models\Concerns;

use App\Models\Scopes\WarehouseScope;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

trait BelongsToWarehouse
{
    protected static function bootBelongsToWarehouse(): void
    {
        static::addGlobalScope(new WarehouseScope);

        static::creating(function ($model) {
            $user = Auth::user();
            if ($user && $user->warehouse_id && empty($model->warehouse_id)) {
                $model->warehouse_id = $user->warehouse_id;
            }
        });
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class)->withTrashed();
    }
}
