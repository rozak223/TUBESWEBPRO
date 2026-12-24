<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Booking;
use App\Models\BookingPassenger;
use App\Models\BusRoute;
use App\Models\Fleet;
use App\Models\Schedule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $paidStatuses = ['paid', 'rescheduled'];

        $stats = [
            'total_revenue' => Booking::whereIn('status_pembayaran', $paidStatuses)->sum('total_setelah_diskon'),
            'total_discount' => Booking::whereIn('status_pembayaran', $paidStatuses)->sum('diskon'),
            'total_commission' => Booking::whereIn('status_pembayaran', $paidStatuses)->sum('komisi_agen_nominal'),
            'total_bookings' => Booking::count(),
            'paid_bookings' => Booking::whereIn('status_pembayaran', $paidStatuses)->count(),
            'pending_bookings' => Booking::where('status_pembayaran', 'pending')->count(),
            'refund_requests' => Booking::where('refund_status', 'requested')->count(),
            'total_passengers' => BookingPassenger::whereHas('booking', fn ($q) => $q->whereIn('status_pembayaran', $paidStatuses))->count(),
            'active_fleets' => Fleet::where('is_active', true)->count(),
            'active_routes' => BusRoute::where('is_active', true)->count(),
            'upcoming_schedules' => Schedule::where('status', 'scheduled')->where('waktu_keberangkatan', '>=', now())->count(),
            'active_agents' => Agent::where('is_active', true)->count(),
        ];

        $recentBookings = Booking::with(['schedule.fleet', 'schedule.busRoute', 'agent', 'passengers'])
            ->latest()
            ->take(8)
            ->get();

        $upcomingSchedules = Schedule::with(['fleet', 'busRoute'])
            ->where('status', 'scheduled')
            ->where('waktu_keberangkatan', '>=', now())
            ->orderBy('waktu_keberangkatan')
            ->take(6)
            ->get();

        $agentPerformance = Agent::withCount(['bookings' => fn ($q) => $q->whereIn('status_pembayaran', $paidStatuses)])
            ->withSum(['bookings' => fn ($q) => $q->whereIn('status_pembayaran', $paidStatuses)], 'total_setelah_diskon')
            ->withSum(['bookings' => fn ($q) => $q->whereIn('status_pembayaran', $paidStatuses)], 'komisi_agen_nominal')
            ->orderByDesc('bookings_count')
            ->take(5)
            ->get();

        return view('admin.dashboard', compact(
            'stats',
            'recentBookings',
            'upcomingSchedules',
            'agentPerformance'
        ));
    }
}
