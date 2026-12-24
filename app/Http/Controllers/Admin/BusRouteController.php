<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusRoute;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BusRouteController extends Controller
{
    public function index(): View
    {
        $routes = BusRoute::withCount('schedules')->orderBy('kode_trayek')->paginate(12);
        return view('admin.routes.index', compact('routes'));
    }

    public function create(): View
    {
        return view('admin.routes.form', ['route' => new BusRoute(['durasi_menit' => 180, 'is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateRoute($request);
        BusRoute::create($data);

        return redirect()->route('admin.routes.index')->with('success', 'Data trayek/rute berhasil ditambahkan.');
    }

    public function edit(BusRoute $route): View
    {
        return view('admin.routes.form', compact('route'));
    }

    public function update(Request $request, BusRoute $route): RedirectResponse
    {
        $data = $this->validateRoute($request, $route->id);
        $route->update($data);

        return redirect()->route('admin.routes.index')->with('success', 'Data trayek/rute berhasil diperbarui.');
    }

    public function destroy(BusRoute $route): RedirectResponse
    {
        if ($route->schedules()->exists()) {
            return back()->with('error', 'Trayek tidak dapat dihapus karena masih digunakan pada jadwal.');
        }

        $route->delete();
        return redirect()->route('admin.routes.index')->with('success', 'Trayek berhasil dihapus.');
    }

    private function validateRoute(Request $request, ?int $ignoreId = null): array
    {
        $validated = $request->validate([
            'kode_trayek' => ['required', 'string', 'max:30', 'unique:bus_routes,kode_trayek,' . ($ignoreId ?? 'NULL')],
            'kota_asal' => ['required', 'string', 'max:100'],
            'kota_tujuan' => ['required', 'string', 'max:100'],
            'durasi_menit' => ['required', 'integer', 'min:15', 'max:2880'],
            'jarak_km' => ['nullable', 'integer', 'min:1'],
            'boarding_points_text' => ['required', 'string', 'max:1000'],
            'drop_off_points_text' => ['required', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $boarding = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $validated['boarding_points_text']))));
        $dropOff = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $validated['drop_off_points_text']))));

        return [
            'kode_trayek' => strtoupper($validated['kode_trayek']),
            'kota_asal' => $validated['kota_asal'],
            'kota_tujuan' => $validated['kota_tujuan'],
            'durasi_menit' => $validated['durasi_menit'],
            'jarak_km' => $validated['jarak_km'] ?? null,
            'boarding_points' => $boarding,
            'drop_off_points' => $dropOff,
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
