<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Fleet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FleetController extends Controller
{
    public function index(): View
    {
        $fleets = Fleet::withCount('schedules')->latest()->paginate(12);
        return view('admin.fleets.index', compact('fleets'));
    }

    public function create(): View
    {
        return view('admin.fleets.form', ['fleet' => new Fleet(['kapasitas_kursi' => 32, 'layout_kursi' => '2-2', 'is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateFleet($request);
        Fleet::create($data);

        return redirect()->route('admin.fleets.index')->with('success', 'Data armada berhasil ditambahkan.');
    }

    public function edit(Fleet $fleet): View
    {
        return view('admin.fleets.form', compact('fleet'));
    }

    public function update(Request $request, Fleet $fleet): RedirectResponse
    {
        $data = $this->validateFleet($request, $fleet->id);
        $fleet->update($data);

        return redirect()->route('admin.fleets.index')->with('success', 'Data armada berhasil diperbarui.');
    }

    public function destroy(Fleet $fleet): RedirectResponse
    {
        if ($fleet->schedules()->exists()) {
            return back()->with('error', 'Armada tidak dapat dihapus karena masih memiliki jadwal perjalanan.');
        }

        $fleet->delete();
        return redirect()->route('admin.fleets.index')->with('success', 'Armada berhasil dihapus.');
    }

    private function validateFleet(Request $request, ?int $ignoreId = null): array
    {
        $validated = $request->validate([
            'nama_po' => ['required', 'string', 'max:120'],
            'no_lambung' => ['required', 'string', 'max:40'],
            'nomor_polisi' => ['required', 'string', 'max:30', 'unique:fleets,nomor_polisi,' . ($ignoreId ?? 'NULL')],
            'kelas_layanan' => ['required', 'string', 'max:60'],
            'kapasitas_kursi' => ['required', 'integer', 'min:8', 'max:60'],
            'layout_kursi' => ['required', 'in:2-2,2-1'],
            'fasilitas_text' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $fasilitas = array_values(array_filter(array_map(
            'trim',
            explode(',', $validated['fasilitas_text'] ?? '')
        )));

        return [
            'nama_po' => $validated['nama_po'],
            'no_lambung' => strtoupper($validated['no_lambung']),
            'nomor_polisi' => strtoupper($validated['nomor_polisi']),
            'kelas_layanan' => $validated['kelas_layanan'],
            'kapasitas_kursi' => $validated['kapasitas_kursi'],
            'layout_kursi' => $validated['layout_kursi'],
            'fasilitas' => $fasilitas,
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
