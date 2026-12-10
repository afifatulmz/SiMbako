<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWarehouse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Field extends Model
{
    use BelongsToWarehouse;
    use SoftDeletes;

    protected $fillable = [
        'warehouse_id',
        'farmer_id',
        'district_id',
        'season_id',
        'variety_id',
        'name',
        'soil_type',
        'area_ha',
        'latitude',
        'longitude',
        'boundary', // GeoJSON batas lahan (Leaflet)
        'planting_date',
        'photo_path',
        'status',   // menunggu_verifikasi | disetujui | ditolak
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'area_ha' => 'decimal:2',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'boundary' => 'array',
        'planting_date' => 'date',
        'verified_at' => 'datetime',
    ];

    public function farmer(): BelongsTo
    {
        return $this->belongsTo(Farmer::class)->withTrashed();
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class)->withTrashed();
    }

    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class)->withTrashed();
    }

    public function variety(): BelongsTo
    {
        return $this->belongsTo(Variety::class)->withTrashed();
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by')->withTrashed();
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by')->withTrashed();
    }

    public function harvests(): HasMany
    {
        return $this->hasMany(Harvest::class);
    }

    public function plantingSchedules(): HasMany
    {
        return $this->hasMany(PlantingSchedule::class)->orderBy('sequence_order');
    }

    public function statusLogs(): MorphMany
    {
        return $this->morphMany(StatusLog::class, 'loggable')->latest('created_at');
    }

    public function scopeForUser(Builder $query, User $user): Builder
    {
        if ($user->role === 'petugas_lapangan') {
            $districtId = $user->fieldOfficer?->district_id;

            return $districtId
                ? $query->where('district_id', $districtId)
                : $query->whereRaw('1 = 0');
        }

        if ($user->role === 'petani') {
            $farmerId = $user->farmer?->id;

            return $farmerId
                ? $query->where('farmer_id', $farmerId)
                : $query->whereRaw('1 = 0');
        }

        return $query;
    }
}
