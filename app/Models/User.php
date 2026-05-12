<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasUuids, HasApiTokens;

    protected $fillable = ['name', 'email', 'password', 'role'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    // Relationships
    public function assets()
    {
        return $this->hasMany(Asset::class, 'assigned_user_id');
    }

    public function installations()
    {
        return $this->hasMany(PartInstallation::class, 'installed_by');
    }

    public function pulseLogs()
    {
        return $this->hasMany(PulseLog::class, 'performed_by');
    }

    // Scopes
    public function scopeAdmins($query)
    {
        return $query->where('role', 'admin');
    }

    public function scopeTechnicians($query)
    {
        return $query->where('role', 'technician');
    }
}