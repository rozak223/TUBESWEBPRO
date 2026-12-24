@extends('layouts.admin')

@section('title', 'Manifest Penumpang — Admin NusaBus')
@section('header', 'Data Penumpang (Manifest Keberangkatan)')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-4">
    <form method="GET" class="flex flex-wrap items-center gap-2 text-xs">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Nama / NIK / No. WA / Kode Booking..."
            class="rounded-xl border border-slate-300 bg-white px-3 py-2 w-64">
        <select name="schedule_id" class="rounded-xl border border-slate-300 bg-white px-3 py-2">
            <option value="">Semua Jadwal</option>
            @foreach ($schedules as $s)
                <option value="{{ $s->id }}" @selected(request('schedule_id') == $s->id)>
                    [{{ $s->busRoute->kode_trayek }}] {{ $s->fleet->nama_po }} — {{ $s->waktu_keberangkatan->format('d M Y H:i') }}
                </option>
            @endforeach
        </select>
        <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-900 text-white font-semibold">Filter</button>
    </form>
</div>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 text-slate-500 uppercase">
                <tr>
                    <th class="py-3 px-4">Kode Booking</th>
                    <th class="py-3 px-4">Kursi</th>
                    <th class="py-3 px-4">Nama Lengkap</th>
                    <th class="py-3 px-4">No. Identitas (NIK/KTP)</th>
                    <th class="py-3 px-4">No. Telepon / WA</th>
                    <th class="py-3 px-4">Boarding Point</th>
                    <th class="py-3 px-4">Drop-off Point</th>
                    <th class="py-3 px-4">Jadwal</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($passengers as $p)
                    <tr>
                        <td class="py-3 px-4 font-mono font-bold">
                            <a href="{{ route('admin.bookings.show', $p->booking) }}" class="text-emerald-700 hover:underline">{{ $p->booking->kode_booking }}</a>
                        </td>
                        <td class="py-3 px-4"><span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold">{{ $p->nomor_kursi }}</span></td>
                        <td class="py-3 px-4 font-bold text-slate-900">{{ $p->nama_lengkap }}</td>
                        <td class="py-3 px-4 font-mono">{{ $p->nik }}</td>
                        <td class="py-3 px-4">{{ $p->no_telepon }}</td>
                        <td class="py-3 px-4">{{ $p->boarding_point }}</td>
                        <td class="py-3 px-4">{{ $p->drop_off_point }}</td>
                        <td class="py-3 px-4">
                            <div class="font-semibold">{{ $p->booking->schedule->busRoute->kode_trayek }}</div>
                            <div class="text-slate-500">{{ $p->booking->schedule->waktu_keberangkatan->format('d M Y H:i') }}</div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="py-8 text-center text-slate-400">Belum ada data penumpang.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $passengers->links() }}</div>
@endsection
