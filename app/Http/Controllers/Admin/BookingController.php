<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Booking;
use App\Models\BookingPassenger;
use App\Models\Schedule;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(private readonly BookingService $bookingService)
    {
    }

    public function index(Request $request): View
    {
        $query = Booking::with(['schedule.fleet', 'schedule.busRoute', 'agent', 'passengers'])
            ->latest();

        if ($request->filled('search')) {
            $s = trim($request->string('search')->toString());
            $query->where(function ($q) use ($s) {
                $q->where('kode_booking', 'like', "%{$s}%")
                    ->orWhereHas('passengers', fn ($pq) => $pq->where('nama_lengkap', 'like', "%{$s}%")->orWhere('nik', 'like', "%{$s}%"));
            });
        }

        if ($request->filled('status')) {
            $query->where('status_pembayaran', $request->string('status'));
        }

        if ($request->filled('refund_status')) {
            $query->where('refund_status', $request->string('refund_status'));
        }

        if ($request->filled('agent_id')) {
            $query->where('agent_id', $request->integer('agent_id'));
        }

        $bookings = $query->paginate(12)->withQueryString();
        $agents = Agent::orderBy('kode_agen')->get();

        return view('admin.bookings.index', compact('bookings', 'agents'));
    }

    public function create(Request $request): View
    {
        $schedules = Schedule::with(['fleet', 'busRoute'])
            ->where('status', 'scheduled')
            ->where('waktu_keberangkatan', '>=', now())
            ->orderBy('waktu_keberangkatan')
            ->get()
            ->map(function (Schedule $s) {
                $s->occupied_list = $s->occupiedSeats();
                $s->seat_codes = $s->fleet->seatCodes();
                return $s;
            });

        $agents = Agent::where('is_active', true)->orderBy('kode_agen')->get();
        $paymentMethods = Booking::PAYMENT_METHODS;
        $selectedScheduleId = $request->integer('schedule_id') ?: ($schedules->first()?->id);

        return view('admin.bookings.create', compact('schedules', 'agents', 'paymentMethods', 'selectedScheduleId'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'schedule_id' => ['required', 'exists:schedules,id'],
            'agent_id' => ['nullable', 'exists:agents,id'],
            'kode_promo' => ['nullable', 'string', 'max:40'],
            'diskon_manual' => ['nullable', 'integer', 'min:0'],
            'metode_pembayaran' => ['required', 'string', 'in:' . implode(',', Booking::PAYMENT_METHODS)],
            'status_pembayaran' => ['required', 'in:pending,paid'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'passengers' => ['required', 'array', 'min:1', 'max:6'],
            'passengers.*.nama_lengkap' => ['required', 'string', 'max:150'],
            'passengers.*.no_telepon' => ['required', 'string', 'max:30'],
            'passengers.*.nik' => ['required', 'string', 'min:8', 'max:25'],
            'passengers.*.nomor_kursi' => ['required', 'string', 'max:10'],
            'passengers.*.boarding_point' => ['required', 'string', 'max:200'],
            'passengers.*.drop_off_point' => ['required', 'string', 'max:200'],
        ]);

        $booking = $this->bookingService->createBooking($validated, $request->user());

        return redirect()
            ->route('admin.bookings.show', $booking)
            ->with('success', "Transaksi loket/admin {$booking->kode_booking} berhasil dibuat.");
    }

    public function show(Booking $booking): View
    {
        $booking->load(['schedule.fleet', 'schedule.busRoute', 'originalSchedule.busRoute', 'agent', 'passengers', 'user']);
        $refundPolicy = $booking->evaluateRefundPolicy();
        $maxRescheduleDeadline = $booking->maxRescheduleDeadline();
        $passengerCount = $booking->passengers->count();

        $rescheduleCandidates = Schedule::with(['fleet', 'busRoute'])
            ->where('id', '!=', $booking->schedule_id)
            ->where('status', 'scheduled')
            ->where('waktu_keberangkatan', '>=', now())
            ->where('waktu_keberangkatan', '<=', $maxRescheduleDeadline)
            ->orderBy('waktu_keberangkatan')
            ->get()
            ->filter(fn (Schedule $s) => $s->availableSeatCount() >= $passengerCount)
            ->map(function (Schedule $s) use ($booking, $passengerCount) {
                $newTotal = $s->harga_tiket * $passengerCount;
                $diskon = min($booking->diskon, $newTotal);
                $s->selisih_tarif_preview = ($newTotal - $diskon) - $booking->total_setelah_diskon;
                $s->occupied_list = $s->occupiedSeats($booking->id);
                $s->seat_codes = $s->fleet->seatCodes();
                return $s;
            })
            ->values();

        return view('admin.bookings.show', compact(
            'booking',
            'refundPolicy',
            'maxRescheduleDeadline',
            'rescheduleCandidates'
        ));
    }

    public function updateStatus(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'status_pembayaran' => ['required', 'in:pending,paid,cancelled,refunded,rescheduled'],
        ]);

        $booking->update([
            'status_pembayaran' => $data['status_pembayaran'],
            'paid_at' => $data['status_pembayaran'] === 'paid' && !$booking->paid_at ? now() : $booking->paid_at,
        ]);

        return back()->with('success', 'Status pembayaran transaksi berhasil diperbarui.');
    }

    public function processRefund(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject,direct'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        if ($data['decision'] === 'direct') {
            $updated = $this->bookingService->submitRefund($booking, $data['note'] ?: 'Refund diproses oleh Admin', true);
            $msg = $updated->refund_status === 'approved' && $updated->refund_persentase > 0
                ? "Refund {$updated->refund_persentase}% (Rp " . number_format($updated->refund_nominal, 0, ',', '.') . ") disetujui."
                : 'Tiket diproses sebagai Hangus (< H-1, 0% refund).';
            return back()->with('success', $msg);
        }

        $this->bookingService->processRefundDecision($booking, $data['decision'], $data['note'] ?? null);
        return back()->with('success', 'Keputusan refund berhasil disimpan.');
    }

    public function reschedule(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'new_schedule_id' => ['required', 'exists:schedules,id'],
            'seats' => ['required', 'array', 'min:1'],
            'seats.*' => ['required', 'string', 'max:10'],
            'boarding_point' => ['nullable', 'string', 'max:200'],
            'drop_off_point' => ['nullable', 'string', 'max:200'],
        ]);

        $newSchedule = Schedule::findOrFail($data['new_schedule_id']);
        $this->bookingService->rescheduleBooking(
            $booking,
            $newSchedule,
            $data['seats'],
            $data['boarding_point'] ?? null,
            $data['drop_off_point'] ?? null
        );

        return back()->with('success', 'Reschedule transaksi berhasil diproses.');
    }

    public function passengers(Request $request): View
    {
        $query = BookingPassenger::with(['booking.schedule.fleet', 'booking.schedule.busRoute', 'booking.agent'])
            ->latest();

        if ($request->filled('search')) {
            $s = trim($request->string('search')->toString());
            $query->where(function ($q) use ($s) {
                $q->where('nama_lengkap', 'like', "%{$s}%")
                    ->orWhere('nik', 'like', "%{$s}%")
                    ->orWhere('no_telepon', 'like', "%{$s}%")
                    ->orWhereHas('booking', fn ($bq) => $bq->where('kode_booking', 'like', "%{$s}%"));
            });
        }

        if ($request->filled('schedule_id')) {
            $query->whereHas('booking', fn ($bq) => $bq->where('schedule_id', $request->integer('schedule_id')));
        }

        $passengers = $query->paginate(15)->withQueryString();
        $schedules = Schedule::with(['busRoute', 'fleet'])->orderByDesc('waktu_keberangkatan')->get();

        return view('admin.passengers.index', compact('passengers', 'schedules'));
    }
}
