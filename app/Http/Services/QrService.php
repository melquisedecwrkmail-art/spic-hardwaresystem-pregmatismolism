<?php

namespace App\Services;

use Illuminate\Support\Str;

class QrService
{
    // Generates: ASSET-3F9A2C, PART-7D1B4E, etc.
    public function generateCode(string $type): string
    {
        $prefix = strtoupper($type);
        do {
            $code = $prefix . '-' . strtoupper(Str::random(6));
        } while ($this->codeExists($type, $code));

        return $code;
    }

    private function codeExists(string $type, string $code): bool
    {
        $table = match($type) {
            'asset' => 'assets',
            'part'  => 'parts',
            default => 'assets',
        };

        return \DB::table($table)->where('qr_code', $code)->exists();
    }
}