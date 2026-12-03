<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWarehouse;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Harvest extends Model
{
    use BelongsToWarehouse;

    protected $fillable = [
        'warehouse_id',
        'field_id',
        'season_id',
        'harvest_date',
        'leaf_stage',   // kaki | tengah | pucuk
        'weight_kg',
        'notes',
        'recorded_by',
    ];

    protected $casts = [
        'harvest_date' => 'date',
        'weight_kg'    => 'decimal:2',
    ];

    public function field(): BelongsTo
    {
        return $this->belongsTo(Field::class);
    }

    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function inspections(): HasMany
    {
        return $this->hasMany(Inspection::class);
    }
}
