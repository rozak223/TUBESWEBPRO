<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Promo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PromoController extends Controller
{
    public function index(): View
    {
        $promos = Promo::latest()->paginate(12);
        return view('admin.promos.index', compact('promos'));
    }

    public function create(): View
    {
        return view('admin.promos.form', ['promo' => new Promo(['tipe' => 'percent', 'is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatePromo($request);
        Promo::create($data);

        return redirect()->route('admin.promos.index')->with('success', 'Kode promo berhasil dibuat.');
    }

    public function edit(Promo $promo): View
    {
        return view('admin.promos.form', compact('promo'));
    }

    public function update(Request $request, Promo $promo): RedirectResponse
    {
        $data = $this->validatePromo($request, $promo->id);
        $promo->update($data);

        return redirect()->route('admin.promos.index')->with('success', 'Kode promo berhasil diperbarui.');
    }

    public function destroy(Promo $promo): RedirectResponse
    {
        $promo->delete();
        return redirect()->route('admin.promos.index')->with('success', 'Kode promo berhasil dihapus.');
    }

    private function validatePromo(Request $request, ?int $ignoreId = null): array
    {
        $validated = $request->validate([
            'kode_promo' => ['required', 'string', 'max:40', 'unique:promos,kode_promo,' . ($ignoreId ?? 'NULL')],
            'nama_promo' => ['required', 'string', 'max:120'],
            'tipe' => ['required', 'in:percent,fixed'],
            'nilai' => ['required', 'integer', 'min:1'],
            'maks_diskon' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        return [
            'kode_promo' => strtoupper(trim($validated['kode_promo'])),
            'nama_promo' => $validated['nama_promo'],
            'tipe' => $validated['tipe'],
            'nilai' => $validated['nilai'],
            'maks_diskon' => $validated['maks_diskon'] ?: null,
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
