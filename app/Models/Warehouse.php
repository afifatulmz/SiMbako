<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Warehouse extends Model
{
    use SoftDeletes;

    protected $fillable = ['code', 'name', 'address', 'district_id', 'phone'];

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class)->withTrashed();
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function varieties(): HasMany
    {
        return $this->hasMany(Variety::class);
    }

    public function farmers(): HasMany
    {
        return $this->hasMany(Farmer::class);
    }

    public function fields(): HasMany
    {
        return $this->hasMany(Field::class);
    }

    public function harvests(): HasMany
    {
        return $this->hasMany(Harvest::class);
    }

    public function fieldOfficers(): HasMany
    {
        return $this->hasMany(FieldOfficer::class);
    }

    public function gradeStandards(): HasMany
    {
        return $this->hasMany(GradeStandard::class);
    }

    public function inspections(): HasMany
    {
        return $this->hasMany(Inspection::class);
    }

    public function plantingSchedules(): HasMany
    {
        return $this->hasMany(PlantingSchedule::class);
    }
}
