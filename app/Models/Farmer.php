<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWarehouse;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Farmer extends Model
{
    use BelongsToWarehouse;
    use SoftDeletes;

    protected $fillable = [
        'warehouse_id',
        'user_id',
        'district_id',
        'code',
        'nik',
        'full_name',
        'email',
        'phone',
        'address',
        'status', // menunggu_persetujuan | aktif | nonaktif | ditolak
    ];

    protected $casts = [
        'nik' => 'encrypted',
    ];

    protected function maskedNik(): Attribute
    {
        return Attribute::get(function (): ?string {
            try {
                $nik = $this->nik;
            } catch (DecryptException) {
                $rawNik = $this->getRawOriginal('nik');

                if (is_string($rawNik) && preg_match('/^\d{4,16}$/', $rawNik)) {
                    $nik = $rawNik;
                } else {
                    return null;
                }
            }

            if (! is_string($nik) || $nik === '') {
                return null;
            }

            $length = strlen($nik);

            if ($length <= 4) {
                return str_repeat('*', $length);
            }

            if ($length < 10) {
                return substr($nik, 0, 2).str_repeat('*', $length - 4).substr($nik, -2);
            }

            return substr($nik, 0, 6).str_repeat('*', $length - 10).substr($nik, -4);
        });
    }

    public static function generateCode(): string
    {
        $prefix = 'PTN-'.now()->format('Ym').'-';

        $latest = static::withoutGlobalScopes()
            ->withTrashed()
            ->where('code', 'like', $prefix.'%')
            ->lockForUpdate()
            ->pluck('code')
            ->map(static fn (string $code): int => (int) substr($code, strlen($prefix)))
            ->max() ?? 0;

        $nextNumber = $latest + 1;

        while (static::withoutGlobalScopes()->withTrashed()->where('code', $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT))->exists()) {
            $nextNumber++;
        }

        return $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class)->withTrashed();
    }

    public function fields(): HasMany
    {
        return $this->hasMany(Field::class);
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
            return $query->where('user_id', $user->id);
        }

        return $query;
    }
}
