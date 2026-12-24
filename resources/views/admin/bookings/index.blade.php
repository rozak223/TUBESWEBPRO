@extends('layouts.admin')

@section('title', 'Transaksi & Booking — Admin NusaBus')
@section('header', 'Manajemen Transaksi, Pembayaran, Refund & Reschedule')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-4">
    <form method="GET" class="flex flex-wrap items-center gap-2 text-xs">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Kode booking / Nama / NIK..."
            class="rounded-xl border border-slate-300 bg-white px-3 py-2 w-56">
        <select name="status" class="rounded-xl border border-slate-300 bg-white px-3 py-2">
            <option value="">Semua Status Bayar</option>
            @foreach (\App\Models\Booking::PAYMENT_STATUSES as $k => $v)
                <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
            @endforeach
        </select>
        <select name="refund_status" class="rounded-xl border border-slate-300 bg-white px-3 py-2">
            <option value="">Semua Status Refund</option>
            <option value="requested" @selected(request('refund_status') === 'requested')>Pengajuan Refund</option>
            <option value="approved" @selected(request('refund_status') === 'approved')>Refund Disetujui</option>
            <option value="rejected" @selected(request('refund_status') === 'rejected')>Refund Ditolak</option>
        </select>
        <select name="agent_id" class="rounded-xl border border-slate-300 bg-white px-3 py-2">
            <option value="">Semua Agen</option>
            @foreach ($agents as $ag)
                <option value="{{ $ag->id }}" @selected(request('agent_id') == $ag->id)>{{ $ag->kode_agen }} — {{ $ag->nama_petugas }}</option>
            @endforeach
        </select>
        <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-900 text-white font-semibold">Cari</button>
    </form>

    <a href="{{ route('admin.bookings.create') }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
        + Pemesanan Loket (POS)
    </a>
</div>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 text-slate-500 uppercase">
                <tr>
                    <th class="py-3 px-4">Kode Booking</th>
                    <th class="py-3 px-4">Perjalanan &amp; Armada</th>
                    <th class="py-3 px-4">Penumpang</th>
                    <th class="py-3 px-4">Agen / Metode</th>
                    <th class="py-3 px-4">Rincian Bayar</th>
                    <th class="py-3 px-4">Status</th>
                    <th class="py-3 px-4 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($bookings as $b)
                    <tr>
                        <td class="py-3 px-4">
                            <div class="font-mono font-bold text-slate-900">{{ $b->kode_booking }}</div>
                            <div class="text-[11px] text-slate-400">{{ $b->created_at->format('d/m/Y H:i') }}</div>
                        </td>
                        <td class="py-3 px-4">
                            <div class="font-bold">{{ $b->schedule->busRoute->kode_trayek }} &bull; {{ $b->schedule->fleet->nama_po }}</div>
                            <div class="text-slate-500">{{ $b->schedule->waktu_keberangkatan->format('d M Y, H:i') }} WIB</div>
                        </td>
                        <td class="py-3 px-4">
                            <div class="font-semibold">{{ $b->passengers->first()?->nama_lengkap }}</div>
                            <div class="text-slate-500">{{ $b->jumlah_kursi }} kursi ({{ $b->passengers->pluck('nomor_kursi')->join(', ') }})</div>
                        </td>
                        <td class="py-3 px-4">
                            <div>{{ $b->agent ? $b->agent->kode_agen . ' (' . $b->agent->nama_petugas . ')' : 'Online Mandiri' }}</div>
                            <div class="text-slate-500">{{ $b->metode_pembayaran }}</div>
                        </td>
                        <td class="py-3 px-4">
                            <div class="font-bold text-emerald-700">Rp {{ number_format($b->total_setelah_diskon, 0, ',', '.') }}</div>
                            @if ($b->diskon > 0)
                                <div class="text-[11px] text-slate-400">Diskon: Rp {{ number_format($b->diskon, 0, ',', '.') }}</div>
                            @endif
                        </td>
                        <td class="py-3 px-4">
                            <span class="px-2 py-0.5 rounded bg-slate-100 font-semibold">
                                {{ \App\Models\Booking::PAYMENT_STATUSES[$b->status_pembayaran] ?? $b->status_pembayaran }}
                            </span>
                            @if ($b->refund_status !== 'none')
                                <span class="block mt-1 px-2 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">
                                    Refund: {{ strtoupper($b->refund_status) }}
                                </span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-right">
                            <a href="{{ route('admin.bookings.show', $b) }}" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white font-bold hover:bg-slate-800">Kelola</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-8 text-center text-slate-400">Tidak ada data transaksi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $bookings->links() }}</div>
@endsection
