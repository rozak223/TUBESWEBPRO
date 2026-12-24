<?php

namespace App\Services;

use App\Models\Agent;
use App\Models\Booking;
use App\Models\Promo;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    /**
     * Create a new booking with passengers and seat collision verification.
     *
     * @param array<string, mixed> $data
     */
    public function createBooking(array $data, ?User $user = null): Booking
    {
        return DB::transaction(function () use ($data, $user) {
            /** @var Schedule $schedule */
            $schedule = Schedule::with(['fleet', 'busRoute'])
                ->lockForUpdate()
                ->findOrFail($data['schedule_id']);

            if ($schedule->status !== 'scheduled' || $schedule->waktu_keberangkatan->isPast()) {
                throw ValidationException::withMessages([
                    'schedule_id' => 'Jadwal keberangkatan ini sudah tidak tersedia untuk pemesanan.',
                ]);
            }

            $passengers = $data['passengers'] ?? [];
            $seatNumbers = array_values(array_map(fn ($p) => strtoupper(trim($p['nomor_kursi'])), $passengers));

            if (count($seatNumbers) !== count(array_unique($seatNumbers))) {
                throw ValidationException::withMessages([
                    'passengers' => 'Nomor kursi antar penumpang dalam satu pesanan tidak boleh sama.',
                ]);
            }

            $validSeats = $schedule->fleet->seatCodes();
            foreach ($seatNumbers as $seat) {
                if (!in_array($seat, $validSeats, true)) {
                    throw ValidationException::withMessages([
                        'passengers' => "Nomor kursi {$seat} tidak valid untuk armada ini.",
                    ]);
                }
            }

            $occupied = $schedule->occupiedSeats();
            $conflicts = array_intersect($seatNumbers, $occupied);
            if (!empty($conflicts)) {
                throw ValidationException::withMessages([
                    'passengers' => 'Kursi berikut sudah dipesan penumpang lain: ' . implode(', ', $conflicts),
                ]);
            }

            $jumlahKursi = count($passengers);
            $hargaSatuan = (int) $schedule->harga_tiket;
            $totalBayar = $hargaSatuan * $jumlahKursi;

            // Discount from promo code or admin manual discount
            $promo = null;
            $kodePromo = !empty($data['kode_promo']) ? strtoupper(trim($data['kode_promo'])) : null;
            $diskon = (int) ($data['diskon_manual'] ?? 0);

            if ($kodePromo) {
                $promo = Promo::where('kode_promo', $kodePromo)->where('is_active', true)->first();
                if (!$promo) {
                    throw ValidationException::withMessages([
                        'kode_promo' => "Kode promo {$kodePromo} tidak ditemukan atau sudah tidak aktif.",
                    ]);
                }
                $diskon = $promo->calculateDiscount($totalBayar);
            }

            $diskon = max(0, min($diskon, $totalBayar));
            $totalSetelahDiskon = $totalBayar - $diskon;

            // Agent & commission calculation
            $agent = null;
            $komisiNominal = 0;
            if (!empty($data['agent_id'])) {
                $agent = Agent::find($data['agent_id']);
                if ($agent && $agent->persentase_komisi !== null) {
                    $komisiNominal = (int) round($totalSetelahDiskon * ($agent->persentase_komisi / 100));
                }
            }

            $statusPembayaran = $data['status_pembayaran'] ?? 'pending';
            $paidAt = $statusPembayaran === 'paid' ? now() : null;

            $booking = Booking::create([
                'kode_booking' => Booking::generateBookingCode(),
                'user_id' => $user?->id,
                'schedule_id' => $schedule->id,
                'agent_id' => $agent?->id,
                'promo_id' => $promo?->id,
                'kode_promo' => $promo?->kode_promo,
                'harga_satuan_tiket' => $hargaSatuan,
                'jumlah_kursi' => $jumlahKursi,
                'total_bayar' => $totalBayar,
                'diskon' => $diskon,
                'total_setelah_diskon' => $totalSetelahDiskon,
                'metode_pembayaran' => $data['metode_pembayaran'],
                'status_pembayaran' => $statusPembayaran,
                'paid_at' => $paidAt,
                'komisi_agen_nominal' => $komisiNominal,
                'ketentuan_refund_reschedule' => Booking::POLICY_SUMMARY,
                'refund_status' => 'none',
                'catatan' => $data['catatan'] ?? null,
            ]);

            foreach ($passengers as $p) {
                $booking->passengers()->create([
                    'nama_lengkap' => trim($p['nama_lengkap']),
                    'no_telepon' => trim($p['no_telepon']),
                    'nik' => trim($p['nik']),
                    'nomor_kursi' => strtoupper(trim($p['nomor_kursi'])),
                    'boarding_point' => trim($p['boarding_point']),
                    'drop_off_point' => trim($p['drop_off_point']),
                ]);
            }

            return $booking->load(['schedule.fleet', 'schedule.busRoute', 'agent', 'passengers']);
        });
    }

    /**
     * Request or immediately process a refund according to H-3 (100%) / < H-1 (hangus) policy.
     */
    public function submitRefund(Booking $booking, string $alasan, bool $autoApprove = false): Booking
    {
        return DB::transaction(function () use ($booking, $alasan, $autoApprove) {
            $booking->load('schedule');
            if (!$booking->canBeRefundedOrRescheduled()) {
                throw ValidationException::withMessages([
                    'refund' => 'Transaksi ini tidak memenuhi syarat status untuk pengajuan refund.',
                ]);
            }

            $policy = $booking->evaluateRefundPolicy();

            if ($policy['is_hangus']) {
                // Kurang dari H-1 (< 24 jam): tiket hangus, tidak ada pengembalian dana
                $booking->update([
                    'refund_status' => $autoApprove ? 'approved' : 'rejected',
                    'refund_persentase' => 0,
                    'refund_nominal' => 0,
                    'refund_alasan' => $alasan . ' [Sistem: ' . $policy['label'] . ']',
                    'refund_processed_at' => now(),
                    'status_pembayaran' => $autoApprove ? 'cancelled' : $booking->status_pembayaran,
                ]);
                return $booking->fresh();
            }

            $booking->update([
                'refund_status' => $autoApprove ? 'approved' : 'requested',
                'refund_persentase' => $policy['percentage'],
                'refund_nominal' => $policy['nominal'],
                'refund_alasan' => $alasan,
                'refund_processed_at' => $autoApprove ? now() : null,
                'status_pembayaran' => $autoApprove ? 'refunded' : $booking->status_pembayaran,
            ]);

            return $booking->fresh();
        });
    }

    /**
     * Approve or reject a pending refund request (Admin side).
     */
    public function processRefundDecision(Booking $booking, string $decision, ?string $note = null): Booking
    {
        return DB::transaction(function () use ($booking, $decision, $note) {
            $booking->load('schedule');
            $policy = $booking->evaluateRefundPolicy();

            if ($decision === 'approve') {
                if ($policy['is_hangus']) {
                    $booking->update([
                        'refund_status' => 'rejected',
                        'refund_persentase' => 0,
                        'refund_nominal' => 0,
                        'refund_alasan' => trim(($booking->refund_alasan ?? '') . ' | Ditolak: < H-1 (Hangus)'),
                        'refund_processed_at' => now(),
                    ]);
                } else {
                    $booking->update([
                        'refund_status' => 'approved',
                        'refund_persentase' => $booking->refund_persentase ?? $policy['percentage'],
                        'refund_nominal' => $booking->refund_nominal ?? $policy['nominal'],
                        'refund_processed_at' => now(),
                        'status_pembayaran' => 'refunded',
                        'catatan' => $note ? trim(($booking->catatan ?? '') . "\n[Refund Approved] " . $note) : $booking->catatan,
                    ]);
                }
            } else {
                $booking->update([
                    'refund_status' => 'rejected',
                    'refund_processed_at' => now(),
                    'refund_alasan' => $note ? trim(($booking->refund_alasan ?? '') . ' | Catatan Admin: ' . $note) : $booking->refund_alasan,
                ]);
            }

            return $booking->fresh();
        });
    }

    /**
     * Reschedule a booking to a new schedule within H+3 of the initial schedule,
     * adjusting fare difference (selisih tarif) and reassigning seats.
     *
     * @param list<string> $newSeats
     */
    public function rescheduleBooking(Booking $booking, Schedule $newSchedule, array $newSeats, ?string $boardingPoint = null, ?string $dropOffPoint = null): Booking
    {
        return DB::transaction(function () use ($booking, $newSchedule, $newSeats, $boardingPoint, $dropOffPoint) {
            $booking->load(['schedule.busRoute', 'passengers', 'agent']);
            $newSchedule->load(['fleet', 'busRoute']);

            if (!$booking->canBeRefundedOrRescheduled()) {
                throw ValidationException::withMessages([
                    'reschedule' => 'Hanya transaksi berstatus Lunas yang dapat melakukan reschedule.',
                ]);
            }

            if ($newSchedule->id === $booking->schedule_id) {
                throw ValidationException::withMessages([
                    'new_schedule_id' => 'Pilih jadwal keberangkatan yang berbeda dari jadwal saat ini.',
                ]);
            }

            if ($newSchedule->status !== 'scheduled' || $newSchedule->waktu_keberangkatan->isPast()) {
                throw ValidationException::withMessages([
                    'new_schedule_id' => 'Jadwal tujuan sudah berangkat atau tidak aktif.',
                ]);
            }

            $maxDeadline = $booking->maxRescheduleDeadline();
            $initialDeparture = $booking->initialDepartureTime();

            if ($newSchedule->waktu_keberangkatan->gt($maxDeadline)) {
                throw ValidationException::withMessages([
                    'new_schedule_id' => 'Reschedule maksimal H+3 dari jadwal awal (' . $maxDeadline->format('d M Y H:i') . ').',
                ]);
            }

            if ($newSchedule->waktu_keberangkatan->lt($initialDeparture->copy()->startOfDay()->subDays(1)) && $newSchedule->waktu_keberangkatan->isPast()) {
                throw ValidationException::withMessages([
                    'new_schedule_id' => 'Jadwal tujuan tidak boleh di masa lalu.',
                ]);
            }

            $passengerCount = $booking->passengers->count();
            $normalizedSeats = array_values(array_map(fn ($s) => strtoupper(trim($s)), $newSeats));

            if (count($normalizedSeats) !== $passengerCount) {
                throw ValidationException::withMessages([
                    'seats' => "Anda harus memilih tepat {$passengerCount} kursi baru.",
                ]);
            }

            if (count($normalizedSeats) !== count(array_unique($normalizedSeats))) {
                throw ValidationException::withMessages([
                    'seats' => 'Nomor kursi yang dipilih tidak boleh duplikat.',
                ]);
            }

            $validSeats = $newSchedule->fleet->seatCodes();
            $occupied = $newSchedule->occupiedSeats($booking->id);

            foreach ($normalizedSeats as $seat) {
                if (!in_array($seat, $validSeats, true)) {
                    throw ValidationException::withMessages([
                        'seats' => "Kursi {$seat} tidak valid pada armada tujuan.",
                    ]);
                }
                if (in_array($seat, $occupied, true)) {
                    throw ValidationException::withMessages([
                        'seats' => "Kursi {$seat} pada jadwal tujuan sudah terisi.",
                    ]);
                }
            }

            $oldSchedule = $booking->schedule;
            $oldTotalAfterDiscount = (int) $booking->total_setelah_diskon;

            $newUnitPrice = (int) $newSchedule->harga_tiket;
            $newTotalBayar = $newUnitPrice * $passengerCount;
            $diskon = min((int) $booking->diskon, $newTotalBayar);
            $newTotalAfterDiscount = $newTotalBayar - $diskon;
            $selisihTarif = $newTotalAfterDiscount - $oldTotalAfterDiscount;

            $komisiNominal = $booking->komisi_agen_nominal;
            if ($booking->agent && $booking->agent->persentase_komisi !== null) {
                $komisiNominal = (int) round($newTotalAfterDiscount * ($booking->agent->persentase_komisi / 100));
            }

            $logEntry = sprintf(
                '[%s] %s (%s) -> %s (%s) | Selisih tarif: %sRp %s',
                now()->format('d/m/Y H:i'),
                $oldSchedule->busRoute->kode_trayek,
                $oldSchedule->waktu_keberangkatan->format('d M Y H:i'),
                $newSchedule->busRoute->kode_trayek,
                $newSchedule->waktu_keberangkatan->format('d M Y H:i'),
                $selisihTarif > 0 ? '+' : ($selisihTarif < 0 ? '-' : ''),
                number_format(abs($selisihTarif), 0, ',', '.')
            );

            $existingNotes = $booking->reschedule_catatan ? $booking->reschedule_catatan . "\n" : '';

            $booking->update([
                'original_schedule_id' => $booking->original_schedule_id ?? $oldSchedule->id,
                'original_waktu_keberangkatan' => $booking->original_waktu_keberangkatan ?? $oldSchedule->waktu_keberangkatan,
                'schedule_id' => $newSchedule->id,
                'harga_satuan_tiket' => $newUnitPrice,
                'total_bayar' => $newTotalBayar,
                'diskon' => $diskon,
                'total_setelah_diskon' => $newTotalAfterDiscount,
                'komisi_agen_nominal' => $komisiNominal,
                'status_pembayaran' => 'rescheduled',
                'reschedule_count' => $booking->reschedule_count + 1,
                'selisih_tarif' => $selisihTarif,
                'reschedule_catatan' => $existingNotes . $logEntry,
            ]);

            $defaultBoarding = $boardingPoint ?: ($newSchedule->busRoute->boarding_points[0] ?? 'Terminal Utama');
            $defaultDropOff = $dropOffPoint ?: ($newSchedule->busRoute->drop_off_points[0] ?? 'Terminal Tujuan');
            $routeChanged = $oldSchedule->bus_route_id !== $newSchedule->bus_route_id;

            foreach ($booking->passengers->values() as $idx => $passenger) {
                $passenger->update([
                    'nomor_kursi' => $normalizedSeats[$idx],
                    'boarding_point' => $routeChanged ? $defaultBoarding : ($boardingPoint ?: $passenger->boarding_point),
                    'drop_off_point' => $routeChanged ? $defaultDropOff : ($dropOffPoint ?: $passenger->drop_off_point),
                ]);
            }

            return $booking->fresh(['schedule.fleet', 'schedule.busRoute', 'originalSchedule.busRoute', 'agent', 'passengers']);
        });
    }
}
