<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Asset extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'qr_code', 'name', 'serial_number', 'status',
        'office_location', 'assigned_user_id', 'specs', 'purchased_at',
    ];

    protected function casts(): array
    {
        return [
            'specs'        => 'array',
            'purchased_at' => 'datetime',
        ];
    }

    // Relationships
    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function installations()
    {
        return $this->hasMany(PartInstallation::class);
    }

    // The Container View — only currently installed parts
    public function currentParts()
    {
        return $this->hasMany(PartInstallation::class)
                    ->whereNull('removed_at')
                    ->with('part');
    }

    public function pulseLogs()
    {
        return $this->hasMany(PulseLog::class, 'entity_id')
                    ->where('entity_type', 'asset')
                    ->latest();
    }

    public function alerts()
    {
        return $this->hasMany(Alert::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeAtLocation($query, string $location)
    {
        return $query->where('office_location', $location);
    }

    public function scopeByQr($query, string $qrCode)
    {
        return $query->where('qr_code', $qrCode);
    }
}