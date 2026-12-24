@extends('layouts.admin')

@section('title', ($schedule->exists ? 'Edit' : 'Buat') . ' Jadwal — Admin NusaBus')
@section('header', ($schedule->exists ? 'Edit' : 'Buat') . ' Jadwal Keberangkatan')

@section('content')
<div class="max-w-2xl bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
    <form action="{{ $schedule->exists ? route('admin.schedules.update', $schedule) : route('admin.schedules.store') }}" method="POST" class="space-y-4 text-sm">
        @csrf
        @if ($schedule->exists) @method('PUT') @endif

        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Armada Bus *</label>
            <select name="fleet_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                @foreach ($fleets as $f)
                    <option value="{{ $f->id }}" @selected(old('fleet_id', $schedule->fleet_id) == $f->id)>
                        {{ $f->nama_po }} — {{ $f->kelas_layanan }} ({{ $f->no_lambung }} / {{ $f->nomor_polisi }} • {{ $f->kapasitas_kursi }} kursi)
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Trayek / Rute *</label>
            <select name="bus_route_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                @foreach ($routes as $r)
                    <option value="{{ $r->id }}" @selected(old('bus_route_id', $schedule->bus_route_id) == $r->id)>
                        [{{ $r->kode_trayek }}] {{ $r->kota_asal }} &rarr; {{ $r->kota_tujuan }} ({{ $r->formattedDuration() }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal &amp; Jam Keberangkatan *</label>
                <input type="datetime-local" name="waktu_keberangkatan"
                    value="{{ old('waktu_keberangkatan', $schedule->waktu_keberangkatan?->format('Y-m-d\TH:i')) }}" required
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Durasi Menit (kosongkan = default trayek)</label>
                <input type="number" name="durasi_menit" value="{{ old('durasi_menit', $schedule->durasi_menit) }}" min="15"
                    placeholder="Otomatis dari trayek"
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Harga Satuan Tiket (Rp) *</label>
                <input type="number" name="harga_tiket" value="{{ old('harga_tiket', $schedule->harga_tiket ?? 150000) }}" min="10000" step="1000" required
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Status Jadwal *</label>
                <select name="status" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    @foreach (['scheduled' => 'Terjadwal', 'departed' => 'Sudah Berangkat', 'arrived' => 'Sudah Tiba', 'cancelled' => 'Dibatalkan'] as $k => $v)
                        <option value="{{ $k }}" @selected(old('status', $schedule->status) === $k)>{{ $v }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <p class="text-[11px] text-slate-500">Estimasi sampai tujuan akan dihitung otomatis dari waktu keberangkatan + durasi perjalanan.</p>

        <div class="flex gap-2 pt-2">
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">Simpan Jadwal</button>
            <a href="{{ route('admin.schedules.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold text-slate-600">Batal</a>
        </div>
    </form>
</div>
@endsection
