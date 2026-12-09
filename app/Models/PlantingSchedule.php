<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWarehouse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PlantingSchedule extends Model
{
    use BelongsToWarehouse;
    use SoftDeletes;

    protected $fillable = [
        'warehouse_id',
        'field_id',
        'stage_name',
        'sequence_order',
        'planned_date',
        'actual_date',
        'status',
        'notes',
    ];

    protected $casts = [
        'sequence_order' => 'integer',
        'planned_date' => 'date',
        'actual_date' => 'date',
    ];

    public function field(): BelongsTo
    {
        return $this->belongsTo(Field::class)->withTrashed();
    }

    public function effectiveStatus(): string
    {
        if ($this->actual_date !== null || $this->status === 'selesai') {
            return 'selesai';
        }

        if ($this->planned_date && $this->planned_date->lt(today())) {
            return 'terlambat';
        }

        return 'dijadwalkan';
    }

    public function scopeForUser(Builder $query, User $user): Builder
    {
        if ($user->role === 'petugas_lapangan') {
            $districtId = $user->fieldOfficer?->district_id;

            return $districtId
                ? $query->whereHas('field', fn (Builder $q) => $q->withTrashed()->where('district_id', $districtId))
                : $query->whereRaw('1 = 0');
        }

        if ($user->role === 'petani') {
            $farmerId = $user->farmer?->id;

            return $farmerId
                ? $query->whereHas('field', fn (Builder $q) => $q->withTrashed()->where('farmer_id', $farmerId))
                : $query->whereRaw('1 = 0');
        }

        return $query;
    }
}
