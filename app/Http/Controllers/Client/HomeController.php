<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\BusRoute;
use App\Models\Fleet;
use App\Models\Promo;
use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $routes = BusRoute::where('is_active', true)->orderBy('kode_trayek')->get();
        $origins = $routes->pluck('kota_asal')->unique()->sort()->values();
        $destinations = $routes->pluck('kota_tujuan')->unique()->sort()->values();
        $classes = Fleet::where('is_active', true)->distinct()->pluck('kelas_layanan')->sort()->values();

        $upcomingSchedules = Schedule::with(['fleet', 'busRoute'])
            ->where('status', 'scheduled')
            ->where('waktu_keberangkatan', '>=', now())
            ->orderBy('waktu_keberangkatan')
            ->take(6)
            ->get();

        $promos = Promo::where('is_active', true)->get();

        return view('client.home', compact(
            'routes',
            'origins',
            'destinations',
            'classes',
            'upcomingSchedules',
            'promos'
        ));
    }

    public function schedules(Request $request): View
    {
        $routes = BusRoute::where('is_active', true)->orderBy('kode_trayek')->get();
        $origins = $routes->pluck('kota_asal')->unique()->sort()->values();
        $destinations = $routes->pluck('kota_tujuan')->unique()->sort()->values();
        $classes = Fleet::where('is_active', true)->distinct()->pluck('kelas_layanan')->sort()->values();

        $query = Schedule::with(['fleet', 'busRoute'])
            ->where('status', 'scheduled')
            ->where('waktu_keberangkatan', '>=', now());

        if ($request->filled('kode_trayek')) {
            $query->whereHas('busRoute', fn ($q) => $q->where('kode_trayek', $request->string('kode_trayek')));
        }

        if ($request->filled('kota_asal')) {
            $query->whereHas('busRoute', fn ($q) => $q->where('kota_asal', 'like', '%' . $request->string('kota_asal') . '%'));
        }

        if ($request->filled('kota_tujuan')) {
            $query->whereHas('busRoute', fn ($q) => $q->where('kota_tujuan', 'like', '%' . $request->string('kota_tujuan') . '%'));
        }

        if ($request->filled('tanggal')) {
            $query->whereDate('waktu_keberangkatan', $request->string('tanggal'));
        }

        if ($request->filled('kelas_layanan')) {
            $query->whereHas('fleet', fn ($q) => $q->where('kelas_layanan', $request->string('kelas_layanan')));
        }

        if ($request->filled('po')) {
            $query->whereHas('fleet', fn ($q) => $q->where('nama_po', 'like', '%' . $request->string('po') . '%'));
        }

        $sort = $request->string('sort', 'earliest')->toString();
        if ($sort === 'cheapest') {
            $query->orderBy('harga_tiket');
        } elseif ($sort === 'expensive') {
            $query->orderByDesc('harga_tiket');
        } else {
            $query->orderBy('waktu_keberangkatan');
        }

        $minSeats = max(1, (int) $request->input('kursi', 1));
        $schedules = $query->get()->filter(fn (Schedule $s) => $s->availableSeatCount() >= $minSeats)->values();

        return view('client.schedules', compact(
            'schedules',
            'routes',
            'origins',
            'destinations',
            'classes',
            'minSeats'
        ));
    }
}
