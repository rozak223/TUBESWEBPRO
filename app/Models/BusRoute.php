<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BusRoute extends Model
{
    protected $fillable = [
        'kode_trayek',
        'kota_asal',
        'kota_tujuan',
        'durasi_menit',
        'boarding_points',
        'drop_off_points',
        'jarak_km',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'boarding_points' => 'array',
            'drop_off_points' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    public function formattedDuration(): string
    {
        $hours = intdiv($this->durasi_menit, 60);
        $minutes = $this->durasi_menit % 60;

        if ($hours > 0 && $minutes > 0) {
            return "{$hours} jam {$minutes} menit";
        }
        if ($hours > 0) {
            return "{$hours} jam";
        }
        return "{$minutes} menit";
    }
}
