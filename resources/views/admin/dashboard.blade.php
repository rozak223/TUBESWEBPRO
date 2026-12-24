@extends('layouts.admin')

@section('title', 'Dashboard Admin — NusaBus')
@section('header', 'Dashboard Ringkasan Operasional')

@section('content')
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <div class="text-xs font-semibold text-slate-500">Pendapatan Bersih (Setelah Diskon)</div>
        <div class="text-2xl font-extrabold text-emerald-700 mt-1">Rp {{ number_format($stats['total_revenue'], 0, ',', '.') }}</div>
        <div class="text-[11px] text-slate-400 mt-1">Total potongan/diskon: Rp {{ number_format($stats['total_discount'], 0, ',', '.') }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <div class="text-xs font-semibold text-slate-500">Transaksi &amp; Penumpang Lunas</div>
        <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ $stats['paid_bookings'] }} <span class="text-sm font-semibold text-slate-500">transaksi</span></div>
        <div class="text-[11px] text-slate-400 mt-1">{{ $stats['total_passengers'] }} kursi terjual &bull; {{ $stats['pending_bookings'] }} menunggu bayar</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <div class="text-xs font-semibold text-slate-500">Pengajuan Refund Menunggu</div>
        <div class="text-2xl font-extrabold {{ $stats['refund_requests'] > 0 ? 'text-amber-600' : 'text-slate-900' }} mt-1">{{ $stats['refund_requests'] }}</div>
        <div class="text-[11px] text-slate-400 mt-1">
            <a href="{{ route('admin.bookings.index', ['refund_status' => 'requested']) }}" class="text-emerald-700 font-semibold hover:underline">Kelola pengajuan &rarr;</a>
        </div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <div class="text-xs font-semibold text-slate-500">Total Komisi Agen</div>
        <div class="text-2xl font-extrabold text-slate-900 mt-1">Rp {{ number_format($stats['total_commission'], 0, ',', '.') }}</div>
        <div class="text-[11px] text-slate-400 mt-1">{{ $stats['active_agents'] }} agen aktif &bull; {{ $stats['active_fleets'] }} armada</div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Recent Bookings -->
    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-bold text-slate-900">Transaksi Terbaru</h2>
            <a href="{{ route('admin.bookings.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Semua Transaksi &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-500 uppercase">
                    <tr>
                        <th class="py-2.5 px-3">Kode Booking</th>
                        <th class="py-2.5 px-3">Trayek &amp; PO</th>
                        <th class="py-2.5 px-3">Kursi</th>
                        <th class="py-2.5 px-3">Total Akhir</th>
                        <th class="py-2.5 px-3">Status</th>
                        <th class="py-2.5 px-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($recentBookings as $b)
                        <tr>
                            <td class="py-2.5 px-3 font-mono font-bold text-slate-900">{{ $b->kode_booking }}</td>
                            <td class="py-2.5 px-3">
                                <div class="font-semibold">{{ $b->schedule->busRoute->kode_trayek }}</div>
                                <div class="text-slate-400">{{ $b->schedule->fleet->nama_po }}</div>
                            </td>
                            <td class="py-2.5 px-3">{{ $b->jumlah_kursi }} ({{ $b->passengers->pluck('nomor_kursi')->join(', ') }})</td>
                            <td class="py-2.5 px-3 font-bold">Rp {{ number_format($b->total_setelah_diskon, 0, ',', '.') }}</td>
                            <td class="py-2.5 px-3">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold">
                                    {{ \App\Models\Booking::PAYMENT_STATUSES[$b->status_pembayaran] ?? $b->status_pembayaran }}
                                </span>
                                @if ($b->refund_status === 'requested')
                                    <span class="block mt-1 px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-bold text-[10px]">Minta Refund</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-right">
                                <a href="{{ route('admin.bookings.show', $b) }}" class="text-emerald-700 font-bold hover:underline">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-6 text-center text-slate-400">Belum ada transaksi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Agent Performance & Upcoming Trips -->
    <div class="space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-bold text-slate-900">Performa Agen &amp; Petugas</h2>
                <a href="{{ route('admin.agents.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Kelola</a>
            </div>
            <div class="space-y-2.5 text-xs">
                @foreach ($agentPerformance as $ag)
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between">
                        <div>
                            <div class="font-bold text-slate-900">{{ $ag->kode_agen }} — {{ $ag->nama_petugas }}</div>
                            <div class="text-slate-500">{{ $ag->wilayah_agen }} &bull; {{ $ag->bookings_count }} trx</div>
                        </div>
                        <div class="text-right">
                            <div class="font-bold text-emerald-700">Rp {{ number_format($ag->bookings_sum_komisi_agen_nominal ?? 0, 0, ',', '.') }}</div>
                            <div class="text-[10px] text-slate-400">Komisi ({{ $ag->persentase_komisi ?? 0 }}%)</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-bold text-slate-900">Okupansi Jadwal Terdekat</h2>
                <a href="{{ route('admin.schedules.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Semua</a>
            </div>
            <div class="space-y-2.5 text-xs">
                @foreach ($upcomingSchedules as $sch)
                    @php
                        $cap = $sch->fleet->kapasitas_kursi;
                        $avail = $sch->availableSeatCount();
                        $sold = $cap - $avail;
                    @endphp
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                        <div class="flex justify-between font-bold text-slate-900">
                            <span>{{ $sch->busRoute->kode_trayek }} &bull; {{ $sch->fleet->nama_po }}</span>
                            <span>{{ $sold }}/{{ $cap }} kursi</span>
                        </div>
                        <div class="text-slate-500 mt-0.5">{{ $sch->waktu_keberangkatan->format('d M Y, H:i') }} WIB</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
