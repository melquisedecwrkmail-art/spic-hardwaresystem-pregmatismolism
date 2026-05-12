<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class ConsumableStock extends Model
{
    use HasUuids;

    protected $table = 'consumable_stock';

    protected $fillable = [
        'type', 'brand', 'model',
        'qty_available', 'qty_minimum', 'specs',
    ];

    protected function casts(): array
    {
        return [
            'specs' => 'array',
        ];
    }

    // Scopes
    public function scopeLowStock($query)
    {
        return $query->whereColumn('qty_available', '<=', 'qty_minimum');
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }

    // Helpers
    public function isLowStock(): bool
    {
        return $this->qty_available <= $this->qty_minimum;
    }

    public function decrementStock(int $qty = 1): void
    {
        $this->decrement('qty_available', $qty);
    }

    public function incrementStock(int $qty = 1): void
    {
        $this->increment('qty_available', $qty);
    }
}