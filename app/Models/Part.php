<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Part extends Model
{
    use HasUuids;

    protected $fillable = [
        'qr_code', 'type', 'brand', 'model',
        'serial_number', 'status', 'specs', 'purchased_at',
    ];

    protected function casts(): array
    {
        return [
            'specs'        => 'array',
            'purchased_at' => 'datetime',
        ];
    }

    // Relationships
    public function installations()
    {
        return $this->hasMany(PartInstallation::class);
    }

    // Where is this part right now?
    public function currentInstallation()
    {
        return $this->hasOne(PartInstallation::class)
                    ->whereNull('removed_at')
                    ->with('asset');
    }

    public function pulseLogs()
    {
        return $this->hasMany(PulseLog::class, 'entity_id')
                    ->where('entity_type', 'part')
                    ->latest();
    }

    public function alerts()
    {
        return $this->hasMany(Alert::class);
    }

    // Scopes
    public function scopeInStock($query)
    {
        return $query->where('status', 'in_stock');
    }

    public function scopeInstalled($query)
    {
        return $query->where('status', 'installed');
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }

    public function scopeByQr($query, string $qrCode)
    {
        return $query->where('qr_code', $qrCode);
    }

    // Is this part currently inside a machine?
    public function isInstalled(): bool
    {
        return $this->status === 'installed';
    }
}