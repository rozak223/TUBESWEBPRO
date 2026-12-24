@extends('layouts.client')

@section('title', 'E-Tiket ' . $booking->kode_booking . ' — NusaBus')

@section('content')
@php
    $statusBadge = match($booking->status_pembayaran) {
        'paid' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        'rescheduled' => 'bg-sky-100 text-sky-800 border-sky-200',
        'pending' => 'bg-amber-100 text-amber-800 border-amber-200',
        'refunded' => 'bg-purple-100 text-purple-800 border-purple-200',
        default => 'bg-rose-100 text-rose-800 border-rose-200',
    };
    $statusLabel = \App\Models\Booking::PAYMENT_STATUSES[$booking->status_pembayaran] ?? strtoupper($booking->status_pembayaran);
@endphp

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    @include('partials.flash')

    <!-- Action Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5 print:hidden">
        <div>
            <a href="{{ route('client.schedules') }}" class="text-xs font-semibold text-emerald-700 hover:underline">&larr; Cari Jadwal Lain</a>
            <h1 class="text-2xl font-extrabold text-slate-900">Detail Transaksi &amp; E-Tiket</h1>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700">
                Cetak E-Tiket
            </button>
            @if ($booking->status_pembayaran === 'pending')
                <form action="{{ route('client.bookings.pay', $booking->kode_booking) }}" method="POST">
                    @csrf
                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm">
                        Konfirmasi Bayar Sekarang
                    </button>
                </form>
            @endif
            @if ($booking->canBeRefundedOrRescheduled())
                <a href="{{ route('client.bookings.reschedule', $booking->kode_booking) }}"
                    class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold shadow-sm">
                    Ajukan Reschedule (Maks H+3)
                </a>
            @endif
        </div>
    </div>

    <!-- Main E-Ticket Card -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <!-- Header Banner -->
        <div class="bg-slate-900 text-white px-6 py-5 flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="text-xs text-slate-400 uppercase tracking-wider font-semibold">Kode Booking</div>
                <div class="text-2xl font-extrabold tracking-wide">{{ $booking->kode_booking }}</div>
                <div class="text-xs text-slate-400 mt-0.5">Dibuat: {{ $booking->created_at->format('d M Y, H:i') }} WIB</div>
            </div>
            <div class="text-right">
                <span class="inline-block px-3 py-1 rounded-full border text-xs font-bold {{ $statusBadge }}">
                    {{ $statusLabel }}
                </span>
                @if ($booking->paid_at)
                    <div class="text-[11px] text-slate-300 mt-1">Lunas pada: {{ $booking->paid_at->format('d M Y, H:i') }} WIB</div>
                @endif
            </div>
        </div>

        <div class="p-6 space-y-6">
            <!-- 3. Data Perjalanan & Armada -->
            <div class="border border-slate-200 rounded-xl p-5">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wide">Data Perjalanan &amp; Armada</h2>
                    <span class="px-2.5 py-0.5 rounded-md bg-slate-900 text-white text-xs font-bold">{{ $booking->schedule->busRoute->kode_trayek }}</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
                    <div>
                        <div class="text-slate-500">Nama PO &amp; Kelas</div>
                        <div class="font-bold text-slate-900 text-sm">{{ $booking->schedule->fleet->nama_po }}</div>
                        <div class="text-emerald-700 font-semibold">{{ $booking->schedule->fleet->kelas_layanan }}</div>
                    </div>
                    <div>
                        <div class="text-slate-500">No. Lambung / Polisi</div>
                        <div class="font-bold text-slate-900">{{ $booking->schedule->fleet->no_lambung }}</div>
                        <div class="text-slate-600">{{ $booking->schedule->fleet->nomor_polisi }}</div>
                    </div>
                    <div>
                        <div class="text-slate-500">Tanggal &amp; Jam Berangkat</div>
                        <div class="font-bold text-slate-900">{{ $booking->schedule->waktu_keberangkatan->format('d M Y, H:i') }} WIB</div>
                        <div class="text-slate-600">{{ $booking->schedule->busRoute->kota_asal }} &rarr; {{ $booking->schedule->busRoute->kota_tujuan }}</div>
                    </div>
                    <div>
                        <div class="text-slate-500">Durasi &amp; Estimasi Sampai</div>
                        <div class="font-bold text-slate-900">{{ $booking->schedule->formattedDuration() }}</div>
                        <div class="text-emerald-700 font-semibold">Tiba: {{ $booking->schedule->estimasi_sampai->format('d M Y, H:i') }} WIB</div>
                    </div>
                </div>

                @if ($booking->reschedule_count > 0)
                    <div class="mt-4 p-3 rounded-xl bg-sky-50 border border-sky-200 text-xs text-sky-900">
                        <strong>Riwayat Reschedule ({{ $booking->reschedule_count }}x):</strong>
                        <div>Jadwal awal: {{ $booking->initialDepartureTime()->format('d M Y, H:i') }} WIB &bull; Batas H+3: {{ $maxRescheduleDeadline->format('d M Y, H:i') }} WIB</div>
                        <div>Selisih tarif terakhir:
                            <strong>
                                {{ $booking->selisih_tarif > 0 ? '+Rp ' . number_format($booking->selisih_tarif, 0, ',', '.') . ' (Tambahan)' : ($booking->selisih_tarif < 0 ? '-Rp ' . number_format(abs($booking->selisih_tarif), 0, ',', '.') . ' (Kelebihan)' : 'Rp 0') }}
                            </strong>
                        </div>
                        @if ($booking->reschedule_catatan)
                            <pre class="mt-1 whitespace-pre-wrap font-sans text-[11px] text-sky-800">{{ $booking->reschedule_catatan }}</pre>
                        @endif
                    </div>
                @endif
            </div>

            <!-- 2. Data Penumpang -->
            <div class="border border-slate-200 rounded-xl p-5">
                <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wide mb-3">Data Penumpang ({{ $booking->jumlah_kursi }} Kursi)</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-slate-50 text-slate-500 uppercase">
                            <tr>
                                <th class="py-2.5 px-3">Kursi</th>
                                <th class="py-2.5 px-3">Nama Lengkap</th>
                                <th class="py-2.5 px-3">NIK / KTP</th>
                                <th class="py-2.5 px-3">No. Telepon / WA</th>
                                <th class="py-2.5 px-3">Boarding Point</th>
                                <th class="py-2.5 px-3">Drop-off Point</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($booking->passengers as $p)
                                <tr>
                                    <td class="py-2.5 px-3">
                                        <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold">{{ $p->nomor_kursi }}</span>
                                    </td>
                                    <td class="py-2.5 px-3 font-bold text-slate-900">{{ $p->nama_lengkap }}</td>
                                    <td class="py-2.5 px-3 font-mono">{{ $p->nik }}</td>
                                    <td class="py-2.5 px-3">{{ $p->no_telepon }}</td>
                                    <td class="py-2.5 px-3">{{ $p->boarding_point }}</td>
                                    <td class="py-2.5 px-3">{{ $p->drop_off_point }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 1. Data Transaksi & Pembayaran + 4. Data Agen & Petugas -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="border border-slate-200 rounded-xl p-5 space-y-2 text-xs">
                    <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wide mb-2">Data Transaksi &amp; Pembayaran</h2>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Harga Satuan Tiket</span>
                        <span class="font-semibold">Rp {{ number_format($booking->harga_satuan_tiket, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Jumlah Kursi</span>
                        <span class="font-semibold">{{ $booking->jumlah_kursi }} kursi</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Total Bayar</span>
                        <span class="font-semibold">Rp {{ number_format($booking->total_bayar, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-emerald-700">
                        <span>Diskon / Potongan {{ $booking->kode_promo ? "({$booking->kode_promo})" : '' }}</span>
                        <span class="font-semibold">- Rp {{ number_format($booking->diskon, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between pt-2 border-t border-slate-200 text-sm">
                        <span class="font-bold text-slate-900">Total Bayar Setelah Diskon</span>
                        <span class="font-extrabold text-emerald-700">Rp {{ number_format($booking->total_setelah_diskon, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between pt-2">
                        <span class="text-slate-500">Metode Pembayaran</span>
                        <span class="font-bold text-slate-800">{{ $booking->metode_pembayaran }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Status Pembayaran</span>
                        <span class="font-bold text-slate-800">{{ $statusLabel }}</span>
                    </div>
                </div>

                <div class="border border-slate-200 rounded-xl p-5 flex flex-col justify-between text-xs">
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wide mb-2">Data Agen &amp; Petugas</h2>
                        @if ($booking->agent)
                            <div class="space-y-1.5">
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Kode Agen</span>
                                    <span class="font-bold text-slate-900">{{ $booking->agent->kode_agen }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Nama Petugas</span>
                                    <span class="font-bold text-slate-900">{{ $booking->agent->nama_petugas }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Wilayah Agen</span>
                                    <span class="font-semibold text-slate-800">{{ $booking->agent->wilayah_agen }}</span>
                                </div>
                                @if ($booking->agent->persentase_komisi !== null)
                                    <div class="flex justify-between">
                                        <span class="text-slate-500">Komisi Agen ({{ $booking->agent->persentase_komisi }}%)</span>
                                        <span class="font-semibold text-slate-800">Rp {{ number_format($booking->komisi_agen_nominal, 0, ',', '.') }}</span>
                                    </div>
                                @endif
                            </div>
                        @else
                            <div class="p-3 rounded-lg bg-slate-50 text-slate-600">
                                Pemesanan Mandiri via Website (Tanpa Agen / Petugas Loket).
                            </div>
                        @endif
                    </div>

                    <div class="mt-4 pt-3 border-t border-slate-200 text-[11px] text-slate-600">
                        <strong>Ketentuan Refund &amp; Reschedule:</strong><br>
                        {{ $booking->ketentuan_refund_reschedule }}
                    </div>
                </div>
            </div>

            <!-- Refund Status / Request Box -->
            @if ($booking->refund_status !== 'none')
                <div class="rounded-xl border p-4 text-xs {{ $booking->refund_status === 'approved' ? 'bg-purple-50 border-purple-200 text-purple-900' : ($booking->refund_status === 'requested' ? 'bg-amber-50 border-amber-200 text-amber-900' : 'bg-rose-50 border-rose-200 text-rose-900') }}">
                    <div class="font-bold text-sm">Status Pengajuan Refund: {{ strtoupper($booking->refund_status) }}</div>
                    <div class="mt-1">Persentase: <strong>{{ $booking->refund_persentase ?? 0 }}%</strong> &bull; Nominal Pengembalian: <strong>Rp {{ number_format($booking->refund_nominal ?? 0, 0, ',', '.') }}</strong></div>
                    @if ($booking->refund_alasan)
                        <div class="mt-1">Alasan/Keterangan: {{ $booking->refund_alasan }}</div>
                    @endif
                </div>
            @endif

            @if ($booking->canBeRefundedOrRescheduled() && $booking->refund_status !== 'requested')
                <div class="border border-slate-200 rounded-xl p-5 bg-slate-50 print:hidden">
                    <h3 class="text-sm font-extrabold text-slate-900 mb-1">Ajukan Refund Tiket</h3>
                    <p class="text-xs text-slate-600 mb-3">
                        Evaluasi otomatis saat ini:
                        <strong class="{{ $refundPolicy['is_hangus'] ? 'text-rose-700' : 'text-emerald-700' }}">
                            {{ $refundPolicy['label'] }}
                        </strong>
                        (Estimasi dana kembali: <strong>Rp {{ number_format($refundPolicy['nominal'], 0, ',', '.') }}</strong>)
                    </p>
                    <form action="{{ route('client.bookings.refund', $booking->kode_booking) }}" method="POST" class="flex flex-col sm:flex-row gap-3">
                        @csrf
                        <input type="text" name="refund_alasan" required placeholder="Tuliskan alasan pengajuan refund..."
                            class="flex-1 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs">
                        <button type="submit"
                            onclick="return confirm('Kirim pengajuan refund? {{ $refundPolicy['is_hangus'] ? 'Perhatian: jadwal < H-1 dianggap Hangus (0%).' : '' }}')"
                            class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold">
                            Kirim Pengajuan Refund
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
