<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable, SoftDeletes;

    protected $fillable = [
        'warehouse_id', 'name', 'email', 'google_id', 'phone', 'address', 'pin_hash',
        'role', 'status', 'rejection_reason',
        'created_by', 'approved_by', 'last_login_at',
    ];

    protected $hidden = ['pin_hash'];

    protected $casts = [
        'last_login_at' => 'datetime',
    ];

    public function warehouse()      { return $this->belongsTo(Warehouse::class); }
    public function farmer()         { return $this->hasOne(Farmer::class); }
    public function fieldOfficer()   { return $this->hasOne(FieldOfficer::class); }
    public function creator()        { return $this->belongsTo(User::class, 'created_by'); }
    public function approver()       { return $this->belongsTo(User::class, 'approved_by'); }

    public function isRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isActive(): bool
    {
        return $this->status === 'aktif';
    }
}