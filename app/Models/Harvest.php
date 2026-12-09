<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWarehouse;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Harvest extends Model
{
    use BelongsToWarehouse;
    use SoftDeletes;

    protected $fillable = [
        'warehouse_id',
        'field_id',
        'season_id',
        'note_number',
        'harvest_date',
        'leaf_stage',   // kaki | tengah | pucuk
        'weight_kg',
        'notes',
        'recorded_by',
    ];

    protected $casts = [
        'harvest_date' => 'date',
        'weight_kg' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (Harvest $harvest): void {
            if (empty($harvest->note_number)) {
                $date = $harvest->harvest_date instanceof CarbonInterface
                    ? $harvest->harvest_date
                    : now();
                $harvest->note_number = static::generateNoteNumber($date);
            }
        });
    }

    public static function generateNoteNumber(?CarbonInterface $date = null): string
    {
        $date ??= now();
        $prefix = 'NT-'.$date->format('Ym').'-';

        $latest = static::withoutGlobalScopes()
            ->withTrashed()
            ->where('note_number', 'like', $prefix.'%')
            ->lockForUpdate()
            ->pluck('note_number')
            ->map(static fn (string $note): int => (int) substr($note, strlen($prefix)))
            ->max() ?? 0;

        $nextSequence = $latest + 1;

        while (static::withoutGlobalScopes()->withTrashed()->where('note_number', $prefix.str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT))->exists()) {
            $nextSequence++;
        }

        return $prefix.str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
    }

    public function field(): BelongsTo
    {
        return $this->belongsTo(Field::class)->withTrashed();
    }

    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class)->withTrashed();
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by')->withTrashed();
    }

    public function inspections(): HasMany
    {
        return $this->hasMany(Inspection::class);
    }

    public function sortedWeight(): float
    {
        if ($this->relationLoaded('inspections')) {
            return (float) $this->inspections->sum('weight_kg');
        }

        return (float) $this->inspections()->sum('weight_kg');
    }

    public function weightVariance(): float
    {
        return round((float) $this->weight_kg - $this->sortedWeight(), 2);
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
