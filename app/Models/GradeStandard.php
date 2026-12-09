<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWarehouse;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class GradeStandard extends Model
{
    use BelongsToWarehouse;
    use SoftDeletes;

    protected $fillable = [
        'warehouse_id',
        'leaf_position',   // wrapper | binder | filler
        'grade',           // A | B | C
        'min_moisture',
        'max_moisture',
        'min_integrity',
        'color_criteria',
        'reference_price_per_kg',
        'description',
        'is_active',
    ];

    protected $casts = [
        'min_moisture' => 'decimal:2',
        'max_moisture' => 'decimal:2',
        'min_integrity' => 'decimal:2',
        'reference_price_per_kg' => 'decimal:2',
        'is_active' => 'boolean',
    ];
}
