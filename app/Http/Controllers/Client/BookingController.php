<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Booking;
use App\Models\Promo;
use App\Models\Schedule;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(private readonly BookingService $bookingService)
    {
    }

    public function create(Schedule $schedule): View|RedirectResponse
    {
        $schedule->load(['fleet', 'busRoute']);

        if ($schedule->status !== 'scheduled' || $schedule->waktu_keberangkatan->isPast()) {
            return redirect()->route('client.schedules')
                ->with('error', 'Jadwal perjalanan tersebut sudah berangkat atau tidak tersedia.');
        }

        $seatCodes = $schedule->fleet->seatCodes();
        $occupiedSeats = $schedule->occupiedSeats();
        $agents = Agent::where('is_active', true)->orderBy('kode_agen')->get();
        $promos = Promo::where('is_active', true)->get();
        $paymentMethods = Booking::PAYMENT_METHODS;

        return view('client.booking-create', compact(
            'schedule',
            'seatCodes',
            'occupiedSeats',
            'agents',
            'promos',
            'paymentMethods'
        ));
    }

    public function validatePromo(Request $request): JsonResponse
    {
        $request->validate([
            'kode_promo' => ['required', 'string'],
            'subtotal' => ['required', 'integer', 'min:0'],
        ]);

        $code = strtoupper(trim($request->string('kode_promo')->toString()));
        $promo = Promo::where('kode_promo', $code)->where('is_active', true)->first();

        if (!$promo) {
            return response()->json([
                'valid' => false,
                'message' => 'Kode promo tidak ditemukan atau tidak aktif.',
                'discount' => 0,
            ], 404);
        }

        $discount = $promo->calculateDiscount((int) $request->input('subtotal'));

        return response()->json([
            'valid' => true,
            'message' => "Promo {$promo->nama_promo} berhasil diterapkan!",
            'kode_promo' => $promo->kode_promo,
            'discount' => $discount,
        ]);
    }

    public function store(Request $request, Schedule $schedule): RedirectResponse
    {
        $validated = $request->validate([
            'metode_pembayaran' => ['required', 'string', 'in:' . implode(',', Booking::PAYMENT_METHODS)],
            'agent_id' => ['nullable', 'exists:agents,id'],
            'kode_promo' => ['nullable', 'string', 'max:50'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'passengers' => ['required', 'array', 'min:1', 'max:6'],
            'passengers.*.nama_lengkap' => ['required', 'string', 'max:150'],
            'passengers.*.no_telepon' => ['required', 'string', 'max:30'],
            'passengers.*.nik' => ['required', 'string', 'min:8', 'max:25'],
            'passengers.*.nomor_kursi' => ['required', 'string', 'max:10'],
            'passengers.*.boarding_point' => ['required', 'string', 'max:200'],
            'passengers.*.drop_off_point' => ['required', 'string', 'max:200'],
        ], [
            'passengers.required' => 'Pilih minimal 1 kursi dan lengkapi data penumpang.',
            'passengers.*.nik.min' => 'No. Identitas (NIK/KTP) minimal 8 karakter.',
        ]);

        $booking = $this->bookingService->createBooking([
            'schedule_id' => $schedule->id,
            'agent_id' => $validated['agent_id'] ?? null,
            'kode_promo' => $validated['kode_promo'] ?? null,
            'metode_pembayaran' => $validated['metode_pembayaran'],
            'status_pembayaran' => 'pending',
            'catatan' => $validated['catatan'] ?? null,
            'passengers' => $validated['passengers'],
        ], $request->user());

        return redirect()
            ->route('client.bookings.show', $booking->kode_booking)
            ->with('success', "Pemesanan berhasil dibuat dengan kode booking {$booking->kode_booking}. Silakan selesaikan pembayaran.");
    }

    public function show(Booking $booking): View
    {
        $booking->load(['schedule.fleet', 'schedule.busRoute', 'originalSchedule.busRoute', 'agent', 'passengers']);
        $refundPolicy = $booking->evaluateRefundPolicy();
        $maxRescheduleDeadline = $booking->maxRescheduleDeadline();

        return view('client.booking-show', compact('booking', 'refundPolicy', 'maxRescheduleDeadline'));
    }

    public function confirmPayment(Booking $booking): RedirectResponse
    {
        if ($booking->status_pembayaran !== 'pending') {
            return back()->with('error', 'Status transaksi ini sudah bukan menunggu pembayaran.');
        }

        $booking->update([
            'status_pembayaran' => 'paid',
            'paid_at' => now(),
        ]);

        return back()->with('success', 'Pembayaran berhasil dikonfirmasi! E-Tiket Anda sekarang aktif (Lunas).');
    }

    public function lookupForm(): View
    {
        return view('client.lookup');
    }

    public function lookup(Request $request): RedirectResponse
    {
        $request->validate([
            'kode_booking' => ['required', 'string', 'max:30'],
        ]);

        $code = strtoupper(trim($request->string('kode_booking')->toString()));
        $booking = Booking::where('kode_booking', $code)->first();

        if (!$booking) {
            return back()
                ->withInput()
                ->withErrors(['kode_booking' => "Kode booking {$code} tidak ditemukan."]);
        }

        return redirect()->route('client.bookings.show', $booking->kode_booking);
    }

    public function myBookings(Request $request): View
    {
        $bookings = $request->user()
            ->bookings()
            ->with(['schedule.fleet', 'schedule.busRoute', 'passengers', 'agent'])
            ->latest()
            ->paginate(10);

        return view('client.my-bookings', compact('bookings'));
    }

    public function requestRefund(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'refund_alasan' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $updated = $this->bookingService->submitRefund($booking, $data['refund_alasan'], false);

        if ($updated->refund_status === 'rejected') {
            return back()->with('error', 'Pengajuan refund ditolak sistem karena jadwal kurang dari H-1 (< 24 jam): Tiket Hangus (0%).');
        }

        return back()->with('success', "Pengajuan refund ({$updated->refund_persentase}% = Rp " . number_format($updated->refund_nominal, 0, ',', '.') . ") telah dikirim dan menunggu persetujuan Admin.");
    }

    public function showReschedule(Booking $booking): View|RedirectResponse
    {
        $booking->load(['schedule.fleet', 'schedule.busRoute', 'passengers']);

        if (!$booking->canBeRefundedOrRescheduled()) {
            return redirect()->route('client.bookings.show', $booking->kode_booking)
                ->with('error', 'Hanya tiket berstatus Lunas yang dapat diajukan reschedule.');
        }

        $maxDeadline = $booking->maxRescheduleDeadline();
        $passengerCount = $booking->passengers->count();

        $availableSchedules = Schedule::with(['fleet', 'busRoute'])
            ->where('id', '!=', $booking->schedule_id)
            ->where('status', 'scheduled')
            ->where('waktu_keberangkatan', '>=', now())
            ->where('waktu_keberangkatan', '<=', $maxDeadline)
            ->orderBy('waktu_keberangkatan')
            ->get()
            ->filter(fn (Schedule $s) => $s->availableSeatCount() >= $passengerCount)
            ->map(function (Schedule $s) use ($booking, $passengerCount) {
                $newTotal = $s->harga_tiket * $passengerCount;
                $diskon = min($booking->diskon, $newTotal);
                $newAfterDiscount = $newTotal - $diskon;
                $s->selisih_tarif_preview = $newAfterDiscount - $booking->total_setelah_diskon;
                $s->occupied_seats_list = $s->occupiedSeats($booking->id);
                $s->seat_codes_list = $s->fleet->seatCodes();
                return $s;
            })
            ->values();

        return view('client.reschedule', compact('booking', 'availableSchedules', 'maxDeadline'));
    }

    public function processReschedule(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'new_schedule_id' => ['required', 'exists:schedules,id'],
            'seats' => ['required', 'array', 'min:1'],
            'seats.*' => ['required', 'string', 'max:10'],
            'boarding_point' => ['nullable', 'string', 'max:200'],
            'drop_off_point' => ['nullable', 'string', 'max:200'],
        ]);

        $newSchedule = Schedule::findOrFail($data['new_schedule_id']);
        $updated = $this->bookingService->rescheduleBooking(
            $booking,
            $newSchedule,
            $data['seats'],
            $data['boarding_point'] ?? null,
            $data['drop_off_point'] ?? null
        );

        $diff = $updated->selisih_tarif;
        $diffMsg = $diff > 0
            ? 'Penyesuaian selisih tarif: +Rp ' . number_format($diff, 0, ',', '.') . ' (tambahan biaya).'
            : ($diff < 0
                ? 'Penyesuaian selisih tarif: -Rp ' . number_format(abs($diff), 0, ',', '.') . ' (kelebihan tarif dikembalikan).'
                : 'Tidak ada selisih tarif (Rp 0).');

        return redirect()
            ->route('client.bookings.show', $updated->kode_booking)
            ->with('success', "Reschedule berhasil ke jadwal {$updated->schedule->busRoute->kode_trayek}! {$diffMsg}");
    }
}
