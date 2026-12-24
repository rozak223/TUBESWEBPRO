<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AgentController extends Controller
{
    public function index(): View
    {
        $paidStatuses = ['paid', 'rescheduled'];

        $agents = Agent::withCount(['bookings' => fn ($q) => $q->whereIn('status_pembayaran', $paidStatuses)])
            ->withSum(['bookings' => fn ($q) => $q->whereIn('status_pembayaran', $paidStatuses)], 'total_setelah_diskon')
            ->withSum(['bookings' => fn ($q) => $q->whereIn('status_pembayaran', $paidStatuses)], 'komisi_agen_nominal')
            ->orderBy('kode_agen')
            ->paginate(12);

        return view('admin.agents.index', compact('agents'));
    }

    public function create(): View
    {
        return view('admin.agents.form', ['agent' => new Agent(['is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateAgent($request);
        Agent::create($data);

        return redirect()->route('admin.agents.index')->with('success', 'Data agen & petugas berhasil ditambahkan.');
    }

    public function edit(Agent $agent): View
    {
        return view('admin.agents.form', compact('agent'));
    }

    public function update(Request $request, Agent $agent): RedirectResponse
    {
        $data = $this->validateAgent($request, $agent->id);
        $agent->update($data);

        return redirect()->route('admin.agents.index')->with('success', 'Data agen & petugas berhasil diperbarui.');
    }

    public function destroy(Agent $agent): RedirectResponse
    {
        if ($agent->bookings()->exists()) {
            return back()->with('error', 'Agen tidak dapat dihapus karena masih terhubung dengan transaksi.');
        }

        $agent->delete();
        return redirect()->route('admin.agents.index')->with('success', 'Data agen berhasil dihapus.');
    }

    private function validateAgent(Request $request, ?int $ignoreId = null): array
    {
        $validated = $request->validate([
            'kode_agen' => ['required', 'string', 'max:40', 'unique:agents,kode_agen,' . ($ignoreId ?? 'NULL')],
            'nama_petugas' => ['required', 'string', 'max:120'],
            'wilayah_agen' => ['required', 'string', 'max:150'],
            'persentase_komisi' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'no_telepon' => ['nullable', 'string', 'max:30'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        return [
            'kode_agen' => strtoupper($validated['kode_agen']),
            'nama_petugas' => $validated['nama_petugas'],
            'wilayah_agen' => $validated['wilayah_agen'],
            'persentase_komisi' => $validated['persentase_komisi'] !== '' && $validated['persentase_komisi'] !== null
                ? (float) $validated['persentase_komisi']
                : null,
            'no_telepon' => $validated['no_telepon'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
