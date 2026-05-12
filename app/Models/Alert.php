<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Alert extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $fillable = [
        'asset_id', 'part_id', 'alert_type',
        'severity', 'resolved', 'triggered_at', 'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved'     => 'boolean',
            'triggered_at' => 'datetime',
            'resolved_at'  => 'datetime',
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

    // Scopes
    public function scopeUnresolved($query)
    {
        return $query->where('resolved', false);
    }

    public function scopeCritical($query)
    {
        return $query->where('severity', 'critical');
    }

    // Helpers
    public function resolve(): void
    {
        $this->update([
            'resolved'     => true,
            'resolved_at'  => now(),
        ]);
    }
}