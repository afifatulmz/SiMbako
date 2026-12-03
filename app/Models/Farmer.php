<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWarehouse;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Farmer extends Model
{
    use BelongsToWarehouse;

    protected $fillable = [
        'warehouse_id',
        'user_id',
        'district_id',
        'code',
        'nik',
        'full_name',
        'phone',
        'address',
        'status', // menunggu_persetujuan | aktif | nonaktif | ditolak
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function fields(): HasMany
    {
        return $this->hasMany(Field::class);
    }
}
