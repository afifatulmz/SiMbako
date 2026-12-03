<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWarehouse;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inspection extends Model
{
    use BelongsToWarehouse;

    protected $fillable = [
        'warehouse_id',
        'harvest_id',
        'officer_id',
        'inspected_at',
        'leaf_position', // wrapper | binder | filler
        'grade',         // A | B | C
        'moisture_pct',
        'leaf_integrity', // persentase keutuhan daun
        'color',
        'notes',
    ];

    protected $casts = [
        'inspected_at'  => 'datetime',
        'moisture_pct'  => 'decimal:2',
        'leaf_integrity' => 'decimal:2',
    ];

    public function harvest(): BelongsTo
    {
        return $this->belongsTo(Harvest::class);
    }

    public function officer(): BelongsTo
    {
        return $this->belongsTo(FieldOfficer::class, 'officer_id');
    }
}
