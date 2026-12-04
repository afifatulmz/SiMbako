<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWarehouse;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FieldOfficer extends Model
{
    use BelongsToWarehouse;

    protected $fillable = [
        'warehouse_id',
        'user_id',
        'district_id', // wilayah tugas binaan
        'employee_no',
        'phone',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function inspections(): HasMany
    {
        return $this->hasMany(Inspection::class, 'officer_id');
    }

    public function verifiedFields(): HasMany
    {
        return $this->hasMany(Field::class, 'verified_by', 'user_id');
    }
}
