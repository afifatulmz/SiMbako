<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWarehouse;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Field extends Model
{
    use BelongsToWarehouse;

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
        'status',   // menunggu_verifikasi | disetujui | ditolak
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'area_ha'    => 'decimal:2',
        'latitude'   => 'decimal:8',
        'longitude'  => 'decimal:8',
        'boundary'   => 'array',
        'verified_at' => 'datetime',
    ];

    public function farmer(): BelongsTo
    {
        return $this->belongsTo(Farmer::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }

    public function variety(): BelongsTo
    {
        return $this->belongsTo(Variety::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function harvests(): HasMany
    {
        return $this->hasMany(Harvest::class);
    }
}
