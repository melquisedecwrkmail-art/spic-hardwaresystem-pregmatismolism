<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class PulseLog extends Model
{
    use HasUuids;

    public $timestamps = false; // Only created_at, managed manually

    protected $fillable = [
        'entity_id', 'entity_type', 'action',
        'performed_by', 'before_state', 'after_state',
    ];

    protected function casts(): array
    {
        return [
            'before_state' => 'array',
            'after_state'  => 'array',
            'created_at'   => 'datetime',
        ];
    }

    // Relationships
    public function performer()
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    // Scopes
    public function scopeForEntity($query, string $type, string $id)
    {
        return $query->where('entity_type', $type)->where('entity_id', $id);
    }

    public function scopeForAsset($query, string $id)
    {
        return $query->forEntity('asset', $id);
    }

    public function scopeForPart($query, string $id)
    {
        return $query->forEntity('part', $id);
    }

    // Guard against mutations at the model level too
    public function save(array $options = []): bool
    {
        if (! $this->exists) {
            return parent::save($options);
        }

        throw new \LogicException('PulseLog records are immutable.');
    }

    public function delete(): bool
    {
        throw new \LogicException('PulseLog records cannot be deleted.');
    }
}