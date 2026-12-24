<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Promo extends Model
{
    protected $fillable = [
        'kode_promo',
        'nama_promo',
        'tipe',
        'nilai',
        'maks_diskon',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function calculateDiscount(int $subtotal): int
    {
        if (!$this->is_active || $subtotal <= 0) {
            return 0;
        }

        if ($this->tipe === 'percent') {
            $discount = (int) round($subtotal * ($this->nilai / 100));
            if ($this->maks_diskon !== null && $this->maks_diskon > 0) {
                $discount = min($discount, (int) $this->maks_diskon);
            }
            return min($discount, $subtotal);
        }

        return min((int) $this->nilai, $subtotal);
    }
}
