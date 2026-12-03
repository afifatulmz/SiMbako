<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWarehouse;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Variety extends Model
{
    use BelongsToWarehouse;

    protected $fillable = [
        'warehouse_id',
        'code',          // BNO, VO/Casturi, TBN, dst.
        'name',
        'characteristics',
        'duration_days', // lama masa tanam sampai panen
        'ideal_conditions',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function fields(): HasMany
    {
        return $this->hasMany(Field::class);
    }
}
