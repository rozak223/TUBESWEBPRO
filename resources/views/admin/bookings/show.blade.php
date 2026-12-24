@extends('layouts.admin')

@section('title', 'Detail Transaksi ' . $booking->kode_booking . ' — Admin NusaBus')
@section('header', 'Kelola Transaksi: ' . $booking->kode_booking)

@section('content')
<div class="mb-4 flex items-center justify-between">
    <a href="{{ route('admin.bookings.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">&larr; Kembali ke Daftar Transaksi</a>
    <a href="{{ route('client.bookings.show', $booking->kode_booking) }}" target="_blank" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-bold">Lihat Tampilan E-Tiket Client &nearr;</a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Left 2 columns: Info & Passengers -->
    <div class="lg:col-span-2 space-y-5">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="flex flex-wrap justify-between gap-3 pb-4 border-b border-slate-100">
                <div>
                    <div class="text-xs text-slate-500">Kode Booking</div>
                    <div class="text-xl font-extrabold font-mono text-slate-900">{{ $booking->kode_booking }}</div>
                </div>
                <div class="text-right">
                    <div class="text-xs text-slate-500">Status Saat Ini</div>
                    <span class="inline-block px-3 py-1 rounded-full bg-slate-900 text-white text-xs font-bold">
                        {{ \App\Models\Booking::PAYMENT_STATUSES[$booking->status_pembayaran] ?? $booking->status_pembayaran }}
                    </span>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 py-4 text-xs border-b border-slate-100">
                <div>
                    <div class="text-slate-500">Trayek</div>
                    <div class="font-bold">{{ $booking->schedule->busRoute->kode_trayek }}</div>
                    <div>{{ $booking->schedule->busRoute->kota_asal }} &rarr; {{ $booking->schedule->busRoute->kota_tujuan }}</div>
                </div>
                <div>
                    <div class="text-slate-500">Armada</div>
                    <div class="font-bold">{{ $booking->schedule->fleet->nama_po }}</div>
                    <div>{{ $booking->schedule->fleet->no_lambung }} / {{ $booking->schedule->fleet->nomor_polisi }}</div>
                </div>
                <div>
                    <div class="text-slate-500">Keberangkatan</div>
                    <div class="font-bold">{{ $booking->schedule->waktu_keberangkatan->format('d M Y H:i') }}</div>
                    <div>Est. tiba: {{ $booking->schedule->estimasi_sampai->format('H:i') }}</div>
                </div>
                <div>
                    <div class="text-slate-500">Agen &amp; Petugas</div>
                    @if ($booking->agent)
                        <div class="font-bold">{{ $booking->agent->kode_agen }}</div>
                        <div>{{ $booking->agent->nama_petugas }} ({{ $booking->agent->wilayah_agen }})</div>
                    @else
                        <div class="font-semibold">Online Mandiri</div>
                    @endif
                </div>
            </div>

            <div class="pt-4">
                <h3 class="text-xs font-extrabold uppercase text-slate-500 mb-2">Data Penumpang</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-slate-50 text-slate-500">
                            <tr>
                                <th class="py-2 px-3">Kursi</th>
                                <th class="py-2 px-3">Nama Lengkap</th>
                                <th class="py-2 px-3">NIK / KTP</th>
                                <th class="py-2 px-3">Telepon / WA</th>
                                <th class="py-2 px-3">Boarding &rarr; Drop-off</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($booking->passengers as $p)
                                <tr>
                                    <td class="py-2 px-3 font-bold text-emerald-700">{{ $p->nomor_kursi }}</td>
                                    <td class="py-2 px-3 font-bold text-slate-900">{{ $p->nama_lengkap }}</td>
                                    <td class="py-2 px-3 font-mono">{{ $p->nik }}</td>
                                    <td class="py-2 px-3">{{ $p->no_telepon }}</td>
                                    <td class="py-2 px-3">{{ $p->boarding_point }} &rarr; {{ $p->drop_off_point }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Refund Management -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3 text-xs">
            <h3 class="text-sm font-extrabold text-slate-900">Kelola Refund Tiket</h3>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                <div>Evaluasi Kebijakan Saat Ini: <strong class="{{ $refundPolicy['is_hangus'] ? 'text-rose-700' : 'text-emerald-700' }}">{{ $refundPolicy['label'] }}</strong></div>
                <div>Estimasi Pengembalian: <strong>Rp {{ number_format($refundPolicy['nominal'], 0, ',', '.') }}</strong></div>
                @if ($booking->refund_status !== 'none')
                    <div class="mt-2 pt-2 border-t border-slate-200">
                        Status Refund: <strong>{{ strtoupper($booking->refund_status) }}</strong> &bull;
                        Nominal: <strong>Rp {{ number_format($booking->refund_nominal ?? 0, 0, ',', '.') }} ({{ $booking->refund_persentase ?? 0 }}%)</strong>
                        <div>Alasan: {{ $booking->refund_alasan }}</div>
                    </div>
                @endif
            </div>

            @if ($booking->refund_status === 'requested')
                <div class="flex flex-wrap gap-2">
                    <form action="{{ route('admin.bookings.refund', $booking) }}" method="POST" class="flex gap-2">
                        @csrf
                        <input type="hidden" name="decision" value="approve">
                        <input type="text" name="note" placeholder="Catatan admin (opsional)" class="rounded-lg border border-slate-300 px-3 py-1.5">
                        <button type="submit" class="px-4 py-1.5 rounded-lg bg-emerald-600 text-white font-bold">Setujui Refund</button>
                    </form>
                    <form action="{{ route('admin.bookings.refund', $booking) }}" method="POST">
                        @csrf
                        <input type="hidden" name="decision" value="reject">
                        <button type="submit" class="px-4 py-1.5 rounded-lg bg-rose-600 text-white font-bold">Tolak Refund</button>
                    </form>
                </div>
            @elseif ($booking->canBeRefundedOrRescheduled())
                <form action="{{ route('admin.bookings.refund', $booking) }}" method="POST" class="flex gap-2">
                    @csrf
                    <input type="hidden" name="decision" value="direct">
                    <input type="text" name="note" placeholder="Alasan proses refund oleh admin..." class="flex-1 rounded-lg border border-slate-300 px-3 py-1.5">
                    <button type="submit" class="px-4 py-1.5 rounded-lg bg-rose-600 text-white font-bold">Proses Refund Langsung</button>
                </form>
            @endif
        </div>

        <!-- Admin Reschedule -->
        @if ($booking->canBeRefundedOrRescheduled() && $rescheduleCandidates->isNotEmpty())
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3 text-xs">
                <h3 class="text-sm font-extrabold text-slate-900">Reschedule Admin (Maksimal H+3: {{ $maxRescheduleDeadline->format('d M Y H:i') }})</h3>
                <form action="{{ route('admin.bookings.reschedule', $booking) }}" method="POST" class="space-y-3">
                    @csrf
                    <select name="new_schedule_id" id="adminRescheduleSelect" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                        @foreach ($rescheduleCandidates as $cand)
                            <option value="{{ $cand->id }}"
                                data-seats='@json($cand->seat_codes)'
                                data-occupied='@json($cand->occupied_list)'>
                                [{{ $cand->busRoute->kode_trayek }}] {{ $cand->fleet->nama_po }} — {{ $cand->waktu_keberangkatan->format('d M Y H:i') }} — Selisih: {{ $cand->selisih_tarif_preview >= 0 ? '+Rp ' : '-Rp ' }}{{ number_format(abs($cand->selisih_tarif_preview), 0, ',', '.') }}
                            </option>
                        @endforeach
                    </select>
                    <div id="adminSeatPicker" class="flex flex-wrap gap-1.5"></div>
                    <div id="adminSeatInputs"></div>
                    <button type="submit" id="adminRescheduleBtn" disabled class="px-4 py-2 rounded-xl bg-sky-600 disabled:bg-slate-300 text-white font-bold">
                        Proses Reschedule ({{ $booking->passengers->count() }} kursi)
                    </button>
                </form>
            </div>
            <script>
            document.addEventListener('DOMContentLoaded', () => {
                const req = {{ $booking->passengers->count() }};
                const sel = document.getElementById('adminRescheduleSelect');
                const picker = document.getElementById('adminSeatPicker');
                const inputs = document.getElementById('adminSeatInputs');
                const btn = document.getElementById('adminRescheduleBtn');
                let chosen = [];

                function render() {
                    const opt = sel.options[sel.selectedIndex];
                    const seats = JSON.parse(opt.dataset.seats);
                    const occ = JSON.parse(opt.dataset.occupied);
                    chosen = [];
                    picker.innerHTML = seats.map(s => {
                        const isOcc = occ.includes(s);
                        return `<button type="button" data-as="${s}" ${isOcc ? 'disabled' : ''} class="as-btn px-2.5 py-1 rounded border text-[11px] font-bold ${isOcc ? 'bg-slate-300 text-white cursor-not-allowed' : 'bg-white border-slate-300'}">${s}</button>`;
                    }).join('');
                    picker.querySelectorAll('.as-btn').forEach(b => {
                        if (b.disabled) return;
                        b.addEventListener('click', () => {
                            const s = b.dataset.as;
                            if (chosen.includes(s)) {
                                chosen = chosen.filter(x => x !== s);
                                b.classList.remove('bg-sky-600', 'text-white');
                            } else if (chosen.length < req) {
                                chosen.push(s);
                                b.classList.add('bg-sky-600', 'text-white');
                            }
                            inputs.innerHTML = chosen.map(x => `<input type="hidden" name="seats[]" value="${x}">`).join('');
                            btn.disabled = chosen.length !== req;
                        });
                    });
                    inputs.innerHTML = '';
                    btn.disabled = true;
                }
                sel.addEventListener('change', render);
                render();
            });
            </script>
        @endif
    </div>

    <!-- Right column: Payment breakdown & status update -->
    <div class="space-y-5">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm text-xs space-y-2">
            <h3 class="text-sm font-extrabold text-slate-900 mb-2">Rincian Pembayaran</h3>
            <div class="flex justify-between"><span>Harga Satuan:</span><strong>Rp {{ number_format($booking->harga_satuan_tiket, 0, ',', '.') }}</strong></div>
            <div class="flex justify-between"><span>Jumlah Kursi:</span><strong>{{ $booking->jumlah_kursi }}</strong></div>
            <div class="flex justify-between"><span>Total Bayar:</span><strong>Rp {{ number_format($booking->total_bayar, 0, ',', '.') }}</strong></div>
            <div class="flex justify-between text-emerald-700"><span>Diskon {{ $booking->kode_promo ? "({$booking->kode_promo})" : '' }}:</span><strong>- Rp {{ number_format($booking->diskon, 0, ',', '.') }}</strong></div>
            <div class="flex justify-between text-sm pt-2 border-t"><span>Total Setelah Diskon:</span><strong class="text-emerald-700">Rp {{ number_format($booking->total_setelah_diskon, 0, ',', '.') }}</strong></div>
            <div class="flex justify-between pt-2"><span>Metode:</span><strong>{{ $booking->metode_pembayaran }}</strong></div>
            <div class="flex justify-between"><span>Komisi Agen:</span><strong>Rp {{ number_format($booking->komisi_agen_nominal, 0, ',', '.') }}</strong></div>
            @if ($booking->selisih_tarif != 0)
                <div class="flex justify-between text-sky-700"><span>Selisih Tarif Reschedule:</span><strong>{{ $booking->selisih_tarif > 0 ? '+' : '-' }}Rp {{ number_format(abs($booking->selisih_tarif), 0, ',', '.') }}</strong></div>
            @endif
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm text-xs">
            <h3 class="text-sm font-extrabold text-slate-900 mb-3">Ubah Status Pembayaran</h3>
            <form action="{{ route('admin.bookings.status', $booking) }}" method="POST" class="space-y-3">
                @csrf @method('PATCH')
                <select name="status_pembayaran" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                    @foreach (\App\Models\Booking::PAYMENT_STATUSES as $k => $v)
                        <option value="{{ $k }}" @selected($booking->status_pembayaran === $k)>{{ $v }}</option>
                    @endforeach
                </select>
                <button type="submit" class="w-full py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold">
                    Simpan Status
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
