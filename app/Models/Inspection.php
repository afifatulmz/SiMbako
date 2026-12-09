<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWarehouse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Inspection extends Model
{
    use BelongsToWarehouse;
    use SoftDeletes;

    protected $fillable = [
        'warehouse_id',
        'harvest_id',
        'officer_id',
        'inspector_id',
        'inspected_at',
        'tobacco_condition', // basah | kering
        'leaf_position', // wrapper | binder | filler
        'grade',         // A | B | C
        'weight_kg',
        'moisture_pct',
        'leaf_integrity', // persentase keutuhan daun
        'color',
        'photo_path',
        'notes',
    ];

    protected $casts = [
        'inspected_at' => 'datetime',
        'weight_kg' => 'decimal:2',
        'moisture_pct' => 'decimal:2',
        'leaf_integrity' => 'decimal:2',
    ];

    public function harvest(): BelongsTo
    {
        return $this->belongsTo(Harvest::class)->withTrashed();
    }

    public function officer(): BelongsTo
    {
        return $this->belongsTo(FieldOfficer::class, 'officer_id')->withTrashed();
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspector_id')->withTrashed();
    }

    public function scopeForUser(Builder $query, User $user): Builder
    {
        if ($user->role === 'petugas_lapangan') {
            $districtId = $user->fieldOfficer?->district_id;

            return $districtId
                ? $query->whereHas('harvest', fn (Builder $q) => $q->withTrashed()->whereHas('field', fn (Builder $fq) => $fq->withTrashed()->where('district_id', $districtId)))
                : $query->whereRaw('1 = 0');
        }

        if ($user->role === 'petani') {
            $farmerId = $user->farmer?->id;

            return $farmerId
                ? $query->whereHas('harvest', fn (Builder $q) => $q->withTrashed()->whereHas('field', fn (Builder $fq) => $fq->withTrashed()->where('farmer_id', $farmerId)))
                : $query->whereRaw('1 = 0');
        }

        return $query;
    }
}
