<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Agent extends Model
{
    protected $fillable = [
        'kode_agen',
        'nama_petugas',
        'wilayah_agen',
        'persentase_komisi',
        'no_telepon',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'persentase_komisi' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
