@extends('layouts.client')

@section('title', 'Tiket Saya — NusaBus')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    @include('partials.flash')

    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Riwayat Pemesanan Tiket Saya</h1>
            <p class="text-xs text-slate-500">Daftar transaksi atas nama {{ auth()->user()->name }}</p>
        </div>
        <a href="{{ route('client.schedules') }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
            + Pesan Tiket Baru
        </a>
    </div>

    <div class="space-y-4">
        @forelse ($bookings as $booking)
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-wrap items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span class="font-mono font-extrabold text-slate-900">{{ $booking->kode_booking }}</span>
                        <span class="px-2 py-0.5 rounded bg-slate-900 text-white text-[11px] font-bold">{{ $booking->schedule->busRoute->kode_trayek }}</span>
                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[11px] font-semibold">
                            {{ \App\Models\Booking::PAYMENT_STATUSES[$booking->status_pembayaran] ?? $booking->status_pembayaran }}
                        </span>
                    </div>
                    <div class="text-sm font-bold text-slate-800">{{ $booking->schedule->fleet->nama_po }} ({{ $booking->schedule->fleet->kelas_layanan }})</div>
                    <div class="text-xs text-slate-500">
                        Berangkat: {{ $booking->schedule->waktu_keberangkatan->format('d M Y, H:i') }} WIB &bull;
                        Kursi: {{ $booking->passengers->pluck('nomor_kursi')->join(', ') }}
                    </div>
                </div>
                <div class="flex items-center gap-4">
                    <div class="text-right">
                        <div class="text-xs text-slate-500">Total Setelah Diskon</div>
                        <div class="text-lg font-extrabold text-emerald-700">Rp {{ number_format($booking->total_setelah_diskon, 0, ',', '.') }}</div>
                    </div>
                    <a href="{{ route('client.bookings.show', $booking->kode_booking) }}"
                        class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold">
                        Lihat E-Tiket
                    </a>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-sm text-slate-500">
                Belum ada riwayat pemesanan tiket.
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $bookings->links() }}</div>
</div>
@endsection
