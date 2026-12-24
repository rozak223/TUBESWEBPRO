<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    public const POLICY_SUMMARY = 'Refund H-3 (>= 72 jam): 100%, H-2 s.d. H-1: 50%, < H-1 (< 24 jam): Hangus; Reschedule maksimal H+3 dari jadwal awal & menyesuaikan selisih tarif.';

    public const PAYMENT_METHODS = [
        'Transfer Bank BCA',
        'Transfer Bank Mandiri',
        'Transfer Bank BRI',
        'QRIS',
        'E-Wallet (GoPay / OVO / DANA)',
        'Tunai / Loket Agen',
    ];

    public const PAYMENT_STATUSES = [
        'pending' => 'Menunggu Pembayaran',
        'paid' => 'Lunas',
        'rescheduled' => 'Rescheduled (Lunas)',
        'refunded' => 'Refunded',
        'cancelled' => 'Dibatalkan / Hangus',
    ];

    protected $fillable = [
        'kode_booking',
        'user_id',
        'schedule_id',
        'agent_id',
        'promo_id',
        'kode_promo',
        'harga_satuan_tiket',
        'jumlah_kursi',
        'total_bayar',
        'diskon',
        'total_setelah_diskon',
        'metode_pembayaran',
        'status_pembayaran',
        'paid_at',
        'komisi_agen_nominal',
        'ketentuan_refund_reschedule',
        'refund_status',
        'refund_persentase',
        'refund_nominal',
        'refund_alasan',
        'refund_processed_at',
        'original_schedule_id',
        'original_waktu_keberangkatan',
        'reschedule_count',
        'selisih_tarif',
        'reschedule_catatan',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'paid_at' => 'datetime',
            'refund_processed_at' => 'datetime',
            'original_waktu_keberangkatan' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    public function originalSchedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class, 'original_schedule_id');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    public function promo(): BelongsTo
    {
        return $this->belongsTo(Promo::class);
    }

    public function passengers(): HasMany
    {
        return $this->hasMany(BookingPassenger::class);
    }

    /**
     * Evaluate refund policy based on departure time:
     * - >= 72 hours (H-3): 100%
     * - 24..72 hours (H-2 s.d. H-1): 50%
     * - < 24 hours (< H-1) or past: 0% (Hangus)
     *
     * @return array{eligible: bool, percentage: int, nominal: int, label: string, is_hangus: bool, hours_before: float}
     */
    public function evaluateRefundPolicy(?Carbon $referenceTime = null): array
    {
        $now = $referenceTime ?? now();
        $departure = $this->schedule->waktu_keberangkatan;
        $hoursBefore = $now->diffInMinutes($departure, false) / 60;

        if ($hoursBefore < 24) {
            return [
                'eligible' => false,
                'percentage' => 0,
                'nominal' => 0,
                'label' => $hoursBefore < 0 ? 'Sudah lewat jadwal keberangkatan (Hangus)' : 'Kurang dari H-1 (< 24 jam) — Tiket Hangus (0%)',
                'is_hangus' => true,
                'hours_before' => round($hoursBefore, 1),
            ];
        }

        if ($hoursBefore >= 72) {
            return [
                'eligible' => true,
                'percentage' => 100,
                'nominal' => (int) $this->total_setelah_diskon,
                'label' => 'Memenuhi H-3 (>= 72 jam) — Refund 100%',
                'is_hangus' => false,
                'hours_before' => round($hoursBefore, 1),
            ];
        }

        $nominal = (int) round($this->total_setelah_diskon * 0.5);
        return [
            'eligible' => true,
            'percentage' => 50,
            'nominal' => $nominal,
            'label' => 'Rentang H-2 s.d. H-1 (24–72 jam) — Refund 50%',
            'is_hangus' => false,
            'hours_before' => round($hoursBefore, 1),
        ];
    }

    public function initialDepartureTime(): Carbon
    {
        return $this->original_waktu_keberangkatan ?? $this->schedule->waktu_keberangkatan;
    }

    public function maxRescheduleDeadline(): Carbon
    {
        return $this->initialDepartureTime()->copy()->addDays(3)->endOfDay();
    }

    public function canBeRefundedOrRescheduled(): bool
    {
        return in_array($this->status_pembayaran, ['paid', 'rescheduled'], true)
            && $this->refund_status !== 'approved';
    }

    public static function generateBookingCode(): string
    {
        do {
            $code = 'BK-' . now()->format('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
        } while (self::where('kode_booking', $code)->exists());

        return $code;
    }
}
