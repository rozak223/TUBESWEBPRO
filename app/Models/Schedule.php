<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Schedule extends Model
{
    protected $fillable = [
        'fleet_id',
        'bus_route_id',
        'waktu_keberangkatan',
        'durasi_menit',
        'estimasi_sampai',
        'harga_tiket',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'waktu_keberangkatan' => 'datetime',
            'estimasi_sampai' => 'datetime',
        ];
    }

    public function fleet(): BelongsTo
    {
        return $this->belongsTo(Fleet::class);
    }

    public function busRoute(): BelongsTo
    {
        return $this->belongsTo(BusRoute::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Seat codes currently occupied by active (non-cancelled, non-refunded) bookings.
     *
     * @return list<string>
     */
    public function occupiedSeats(?int $excludeBookingId = null): array
    {
        return BookingPassenger::query()
            ->whereHas('booking', function ($q) use ($excludeBookingId) {
                $q->where('schedule_id', $this->id)
                    ->whereNotIn('status_pembayaran', ['cancelled', 'refunded']);
                if ($excludeBookingId) {
                    $q->where('id', '!=', $excludeBookingId);
                }
            })
            ->pluck('nomor_kursi')
            ->all();
    }

    public function availableSeatCount(): int
    {
        $total = $this->fleet?->kapasitas_kursi ?? 0;
        $occupied = count($this->occupiedSeats());
        return max(0, $total - $occupied);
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
