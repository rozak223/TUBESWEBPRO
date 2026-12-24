<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fleet extends Model
{
    protected $fillable = [
        'nama_po',
        'no_lambung',
        'nomor_polisi',
        'kelas_layanan',
        'kapasitas_kursi',
        'layout_kursi',
        'fasilitas',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'fasilitas' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    /**
     * Generate ordered seat codes based on kapasitas_kursi and layout_kursi (2-2 or 2-1).
     *
     * @return list<string>
     */
    public function seatCodes(): array
    {
        $cols = $this->layout_kursi === '2-1' ? ['A', 'B', 'C'] : ['A', 'B', 'C', 'D'];
        $perRow = count($cols);
        $seats = [];

        for ($i = 0; $i < $this->kapasitas_kursi; $i++) {
            $row = intdiv($i, $perRow) + 1;
            $col = $cols[$i % $perRow];
            $seats[] = $row . $col;
        }

        return $seats;
    }
}
