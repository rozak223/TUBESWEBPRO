<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusRoute;
use App\Models\Fleet;
use App\Models\Schedule;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $query = Schedule::with(['fleet', 'busRoute'])->orderByDesc('waktu_keberangkatan');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('bus_route_id')) {
            $query->where('bus_route_id', $request->integer('bus_route_id'));
        }

        $schedules = $query->paginate(12)->withQueryString();
        $routes = BusRoute::orderBy('kode_trayek')->get();

        return view('admin.schedules.index', compact('schedules', 'routes'));
    }

    public function create(): View
    {
        $fleets = Fleet::where('is_active', true)->orderBy('nama_po')->get();
        $routes = BusRoute::where('is_active', true)->orderBy('kode_trayek')->get();
        $schedule = new Schedule(['status' => 'scheduled', 'waktu_keberangkatan' => now()->addDay()->setTime(8, 0)]);

        return view('admin.schedules.form', compact('schedule', 'fleets', 'routes'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateSchedule($request);
        Schedule::create($data);

        return redirect()->route('admin.schedules.index')->with('success', 'Jadwal keberangkatan berhasil dibuat.');
    }

    public function edit(Schedule $schedule): View
    {
        $fleets = Fleet::orderBy('nama_po')->get();
        $routes = BusRoute::orderBy('kode_trayek')->get();

        return view('admin.schedules.form', compact('schedule', 'fleets', 'routes'));
    }

    public function update(Request $request, Schedule $schedule): RedirectResponse
    {
        $data = $this->validateSchedule($request);
        $schedule->update($data);

        return redirect()->route('admin.schedules.index')->with('success', 'Jadwal keberangkatan berhasil diperbarui.');
    }

    public function destroy(Schedule $schedule): RedirectResponse
    {
        if ($schedule->bookings()->exists()) {
            return back()->with('error', 'Jadwal tidak dapat dihapus karena sudah memiliki data transaksi.');
        }

        $schedule->delete();
        return redirect()->route('admin.schedules.index')->with('success', 'Jadwal berhasil dihapus.');
    }

    private function validateSchedule(Request $request): array
    {
        $validated = $request->validate([
            'fleet_id' => ['required', 'exists:fleets,id'],
            'bus_route_id' => ['required', 'exists:bus_routes,id'],
            'waktu_keberangkatan' => ['required', 'date'],
            'durasi_menit' => ['nullable', 'integer', 'min:15', 'max:2880'],
            'harga_tiket' => ['required', 'integer', 'min:10000'],
            'status' => ['required', 'in:scheduled,departed,arrived,cancelled'],
        ]);

        $route = BusRoute::findOrFail($validated['bus_route_id']);
        $durasi = (int) ($validated['durasi_menit'] ?: $route->durasi_menit);
        $departure = Carbon::parse($validated['waktu_keberangkatan']);
        $arrival = $departure->copy()->addMinutes($durasi);

        return [
            'fleet_id' => $validated['fleet_id'],
            'bus_route_id' => $validated['bus_route_id'],
            'waktu_keberangkatan' => $departure,
            'durasi_menit' => $durasi,
            'estimasi_sampai' => $arrival,
            'harga_tiket' => $validated['harga_tiket'],
            'status' => $validated['status'],
        ];
    }
}
