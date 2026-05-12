<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class PartInstallation extends Model
{
    use HasUuids;

    protected $fillable = [
        'asset_id', 'part_id', 'installed_by',
        'installed_at', 'removed_at', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'installed_at' => 'datetime',
            'removed_at'   => 'datetime',
        ];
    }

    // Relationships
    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }

    public function part()
    {
        return $this->belongsTo(Part::class);
    }

    public function installedBy()
    {
        return $this->belongsTo(User::class, 'installed_by');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->whereNull('removed_at');
    }

    public function scopeHistory($query)
    {
        return $query->whereNotNull('removed_at');
    }

    // Helpers
    public function isActive(): bool
    {
        return is_null($this->removed_at);
    }

    public function daysInstalled(): int
    {
        $end = $this->removed_at ?? now();
        return (int) $this->installed_at->diffInDays($end);
    }
}