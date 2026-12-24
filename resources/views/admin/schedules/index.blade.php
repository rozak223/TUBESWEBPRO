@extends('layouts.admin')

@section('title', 'Jadwal Keberangkatan — Admin NusaBus')
@section('header', 'Manajemen Jadwal Perjalanan')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-4">
    <form method="GET" class="flex flex-wrap items-center gap-2 text-xs">
        <select name="bus_route_id" class="rounded-xl border border-slate-300 bg-white px-3 py-2">
            <option value="">Semua Trayek</option>
            @foreach ($routes as $r)
                <option value="{{ $r->id }}" @selected(request('bus_route_id') == $r->id)>{{ $r->kode_trayek }}</option>
            @endforeach
        </select>
        <select name="status" class="rounded-xl border border-slate-300 bg-white px-3 py-2">
            <option value="">Semua Status</option>
            @foreach (['scheduled' => 'Terjadwal', 'departed' => 'Berangkat', 'arrived' => 'Tiba', 'cancelled' => 'Dibatalkan'] as $k => $v)
                <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
            @endforeach
        </select>
        <button type="submit" class="px-3 py-2 rounded-xl bg-slate-800 text-white font-semibold">Filter</button>
    </form>
    <a href="{{ route('admin.schedules.create') }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">+ Buat Jadwal</a>
</div>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 text-slate-500 uppercase">
                <tr>
                    <th class="py-3 px-4">Trayek</th>
                    <th class="py-3 px-4">Armada (PO / Nopol)</th>
                    <th class="py-3 px-4">Berangkat</th>
                    <th class="py-3 px-4">Durasi &amp; Estimasi Tiba</th>
                    <th class="py-3 px-4">Tarif Tiket</th>
                    <th class="py-3 px-4">Kursi</th>
                    <th class="py-3 px-4">Status</th>
                    <th class="py-3 px-4 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($schedules as $s)
                    <tr>
                        <td class="py-3 px-4">
                            <span class="px-2 py-0.5 rounded bg-slate-900 text-white font-bold">{{ $s->busRoute->kode_trayek }}</span>
                            <div class="text-slate-500 mt-0.5">{{ $s->busRoute->kota_asal }} &rarr; {{ $s->busRoute->kota_tujuan }}</div>
                        </td>
                        <td class="py-3 px-4">
                            <div class="font-bold text-slate-900">{{ $s->fleet->nama_po }} ({{ $s->fleet->kelas_layanan }})</div>
                            <div class="text-slate-500">{{ $s->fleet->no_lambung }} &bull; {{ $s->fleet->nomor_polisi }}</div>
                        </td>
                        <td class="py-3 px-4 font-semibold">{{ $s->waktu_keberangkatan->format('d M Y H:i') }}</td>
                        <td class="py-3 px-4">
                            <div>{{ $s->formattedDuration() }}</div>
                            <div class="text-emerald-700">Tiba: {{ $s->estimasi_sampai->format('d M Y H:i') }}</div>
                        </td>
                        <td class="py-3 px-4 font-bold">Rp {{ number_format($s->harga_tiket, 0, ',', '.') }}</td>
                        <td class="py-3 px-4">Sisa {{ $s->availableSeatCount() }}/{{ $s->fleet->kapasitas_kursi }}</td>
                        <td class="py-3 px-4"><span class="px-2 py-0.5 rounded bg-slate-100 font-semibold">{{ strtoupper($s->status) }}</span></td>
                        <td class="py-3 px-4 text-right space-x-2">
                            <a href="{{ route('admin.schedules.edit', $s) }}" class="text-sky-700 font-bold hover:underline">Edit</a>
                            <form action="{{ route('admin.schedules.destroy', $s) }}" method="POST" class="inline" onsubmit="return confirm('Hapus jadwal ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-rose-600 font-bold hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="py-8 text-center text-slate-400">Belum ada jadwal keberangkatan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $schedules->links() }}</div>
@endsection
