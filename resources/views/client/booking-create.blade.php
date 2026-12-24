@extends('layouts.client')

@section('title', 'Pemesanan Tiket & Pilih Kursi — NusaBus')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="mb-5">
        <a href="{{ route('client.schedules') }}" class="text-xs font-semibold text-emerald-700 hover:underline">&larr; Kembali ke Daftar Jadwal</a>
        <h1 class="text-2xl font-extrabold text-slate-900 mt-1">Pilih Kursi &amp; Lengkapi Data Penumpang</h1>
    </div>

    @include('partials.flash')

    <form action="{{ route('client.bookings.store', $schedule) }}" method="POST" id="bookingForm" class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        @csrf

        <!-- Left Column: Seat Map + Passenger Forms -->
        <div class="lg:col-span-7 space-y-6">
            <!-- Seat Map -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">1. Denah Kursi Bus ({{ $schedule->fleet->layout_kursi }})</h2>
                        <p class="text-xs text-slate-500">Klik kursi tersedia untuk memilih (maksimal 6 kursi per transaksi)</p>
                    </div>
                    <div class="flex items-center gap-3 text-xs">
                        <span class="flex items-center gap-1.5"><span class="w-4 h-4 rounded bg-slate-100 border border-slate-300 inline-block"></span> Tersedia</span>
                        <span class="flex items-center gap-1.5"><span class="w-4 h-4 rounded bg-emerald-600 inline-block"></span> Dipilih</span>
                        <span class="flex items-center gap-1.5"><span class="w-4 h-4 rounded bg-slate-400 inline-block"></span> Terisi</span>
                    </div>
                </div>

                <div class="max-w-sm mx-auto bg-slate-50 border border-slate-200 rounded-2xl p-5">
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-dashed border-slate-300 text-xs text-slate-500 font-semibold">
                        <span>Pintu Depan</span>
                        <span class="px-2.5 py-1 rounded-lg bg-slate-200 text-slate-700">Supir</span>
                    </div>

                    @php
                        $cols = $schedule->fleet->layout_kursi === '2-1' ? 3 : 4;
                        $rows = array_chunk($seatCodes, $cols);
                    @endphp
                    <div class="space-y-2.5">
                        @foreach ($rows as $rowSeats)
                            <div class="flex items-center justify-center gap-2">
                                @foreach ($rowSeats as $idx => $seat)
                                    @php $isOccupied = in_array($seat, $occupiedSeats, true); @endphp
                                    @if ($idx === 2)
                                        <div class="w-7 text-center text-[10px] text-slate-300">|</div>
                                    @endif
                                    <button type="button"
                                        data-seat="{{ $seat }}"
                                        @disabled($isOccupied)
                                        class="seat-btn w-12 h-11 rounded-xl text-xs font-bold border transition
                                        {{ $isOccupied
                                            ? 'bg-slate-400 border-slate-400 text-white cursor-not-allowed opacity-70'
                                            : 'bg-white border-slate-300 text-slate-700 hover:border-emerald-500 hover:bg-emerald-50' }}">
                                        {{ $seat }}
                                    </button>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="mt-4 text-center text-xs text-slate-600">
                    Kursi dipilih: <strong id="selectedSeatsLabel" class="text-emerald-700">Belum ada kursi dipilih</strong>
                </div>
            </div>

            <!-- Dynamic Passenger Data -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
                <h2 class="text-base font-bold text-slate-900 mb-1">2. Data Penumpang</h2>
                <p class="text-xs text-slate-500 mb-4">Sesuai dokumen: Nama lengkap, No. Telepon/WA, No. Identitas (NIK/KTP), Nomor kursi, Boarding point, Drop-off point.</p>

                <div id="passengersContainer" class="space-y-4">
                    <div class="p-6 rounded-xl bg-slate-50 border border-dashed border-slate-300 text-center text-xs text-slate-500">
                        Silakan pilih minimal 1 kursi pada denah di atas untuk mengisi formulir data penumpang.
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Trip Info, Agent, Promo, Payment Breakdown -->
        <div class="lg:col-span-5 space-y-5">
            <!-- Trip Summary -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
                <div class="flex items-center justify-between mb-3">
                    <span class="px-2.5 py-1 rounded-lg bg-slate-900 text-white text-xs font-bold">{{ $schedule->busRoute->kode_trayek }}</span>
                    <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-xs font-bold">{{ $schedule->fleet->kelas_layanan }}</span>
                </div>
                <h3 class="text-lg font-extrabold text-slate-900">{{ $schedule->fleet->nama_po }}</h3>
                <div class="text-xs text-slate-500">No. Lambung: {{ $schedule->fleet->no_lambung }} &bull; Nopol: {{ $schedule->fleet->nomor_polisi }}</div>

                <div class="mt-4 pt-4 border-t border-slate-100 space-y-2 text-xs">
                    <div class="flex justify-between">
                        <span class="text-slate-500">Rute Perjalanan</span>
                        <span class="font-bold text-slate-800">{{ $schedule->busRoute->kota_asal }} &rarr; {{ $schedule->busRoute->kota_tujuan }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Keberangkatan</span>
                        <span class="font-bold text-slate-800">{{ $schedule->waktu_keberangkatan->format('d M Y, H:i') }} WIB</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Durasi Perjalanan</span>
                        <span class="font-semibold text-slate-800">{{ $schedule->formattedDuration() }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Estimasi Sampai</span>
                        <span class="font-bold text-emerald-700">{{ $schedule->estimasi_sampai->format('d M Y, H:i') }} WIB</span>
                    </div>
                </div>
            </div>

            <!-- Agent & Promo & Payment -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Agen / Petugas Penjualan (Opsional)</label>
                    <select name="agent_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Pemesanan Online Mandiri (Tanpa Agen)</option>
                        @foreach ($agents as $agent)
                            <option value="{{ $agent->id }}" @selected(old('agent_id') == $agent->id)>
                                [{{ $agent->kode_agen }}] {{ $agent->nama_petugas }} — {{ $agent->wilayah_agen }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kode Promo / Diskon (Opsional)</label>
                    <div class="flex gap-2">
                        <input type="text" name="kode_promo" id="promoInput" value="{{ old('kode_promo') }}"
                            placeholder="Contoh: HEMAT10"
                            class="flex-1 rounded-xl border border-slate-300 px-3 py-2 text-sm uppercase">
                        <button type="button" id="applyPromoBtn"
                            class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold">
                            Terapkan
                        </button>
                    </div>
                    <div id="promoFeedback" class="text-[11px] mt-1"></div>
                    @if ($promos->isNotEmpty())
                        <div class="flex flex-wrap gap-1.5 mt-2">
                            @foreach ($promos as $promo)
                                <button type="button" data-promo-code="{{ $promo->kode_promo }}"
                                    class="promo-chip px-2 py-0.5 rounded-md bg-amber-50 border border-amber-200 text-amber-800 text-[11px] font-semibold hover:bg-amber-100">
                                    {{ $promo->kode_promo }}
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Metode Pembayaran</label>
                    <select name="metode_pembayaran" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($paymentMethods as $method)
                            <option value="{{ $method }}" @selected(old('metode_pembayaran') === $method)>{{ $method }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Catatan (Opsional)</label>
                    <input type="text" name="catatan" value="{{ old('catatan') }}" placeholder="Catatan tambahan penumpang..."
                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>

                <!-- Price Breakdown -->
                <div class="pt-4 border-t border-slate-200 space-y-2 text-sm">
                    <div class="flex justify-between text-xs">
                        <span class="text-slate-500">Harga Satuan Tiket</span>
                        <span class="font-semibold">Rp {{ number_format($schedule->harga_tiket, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-xs">
                        <span class="text-slate-500">Jumlah Kursi</span>
                        <span id="summarySeatCount" class="font-semibold">0 kursi</span>
                    </div>
                    <div class="flex justify-between text-xs">
                        <span class="text-slate-500">Total Bayar</span>
                        <span id="summarySubtotal" class="font-semibold">Rp 0</span>
                    </div>
                    <div class="flex justify-between text-xs text-emerald-700">
                        <span>Diskon / Potongan</span>
                        <span id="summaryDiscount" class="font-semibold">- Rp 0</span>
                    </div>
                    <div class="flex justify-between items-center pt-2 border-t border-slate-200">
                        <span class="font-bold text-slate-900">Total Bayar Setelah Diskon</span>
                        <span id="summaryFinalTotal" class="text-xl font-extrabold text-emerald-700">Rp 0</span>
                    </div>
                </div>

                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 text-[11px] text-slate-600 leading-relaxed">
                    <strong>Ketentuan Refund &amp; Reschedule:</strong><br>
                    {{ \App\Models\Booking::POLICY_SUMMARY }}
                </div>

                <button type="submit" id="submitBookingBtn" disabled
                    class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:bg-slate-300 disabled:cursor-not-allowed text-white font-bold text-sm shadow-sm transition">
                    Buat Pesanan &amp; Lanjut Pembayaran
                </button>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const unitPrice = {{ (int) $schedule->harga_tiket }};
    const boardingPoints = @json($schedule->busRoute->boarding_points ?? []);
    const dropOffPoints = @json($schedule->busRoute->drop_off_points ?? []);
    const defaultName = @json(auth()->user()?->name ?? '');
    const defaultPhone = @json(auth()->user()?->phone ?? '');

    let selectedSeats = [];
    let currentDiscount = 0;

    const seatButtons = document.querySelectorAll('.seat-btn');
    const selectedSeatsLabel = document.getElementById('selectedSeatsLabel');
    const passengersContainer = document.getElementById('passengersContainer');
    const submitBtn = document.getElementById('submitBookingBtn');
    const promoInput = document.getElementById('promoInput');
    const promoFeedback = document.getElementById('promoFeedback');

    const formatRp = (val) => 'Rp ' + Number(val).toLocaleString('id-ID');

    function updateSummary() {
        const count = selectedSeats.length;
        const subtotal = unitPrice * count;
        const appliedDiscount = Math.min(currentDiscount, subtotal);
        const finalTotal = Math.max(0, subtotal - appliedDiscount);

        document.getElementById('summarySeatCount').textContent = `${count} kursi`;
        document.getElementById('summarySubtotal').textContent = formatRp(subtotal);
        document.getElementById('summaryDiscount').textContent = '- ' + formatRp(appliedDiscount);
        document.getElementById('summaryFinalTotal').textContent = formatRp(finalTotal);

        selectedSeatsLabel.textContent = count > 0 ? selectedSeats.join(', ') : 'Belum ada kursi dipilih';
        submitBtn.disabled = count === 0;
    }

    function preserveFormValues() {
        const saved = {};
        passengersContainer.querySelectorAll('[data-seat-card]').forEach(card => {
            const seat = card.dataset.seatCard;
            saved[seat] = {
                nama: card.querySelector('[data-field="nama"]')?.value || '',
                telp: card.querySelector('[data-field="telp"]')?.value || '',
                nik: card.querySelector('[data-field="nik"]')?.value || '',
                boarding: card.querySelector('[data-field="boarding"]')?.value || '',
                dropoff: card.querySelector('[data-field="dropoff"]')?.value || '',
            };
        });
        return saved;
    }

    function renderPassengerForms() {
        const saved = preserveFormValues();
        if (selectedSeats.length === 0) {
            passengersContainer.innerHTML = `<div class="p-6 rounded-xl bg-slate-50 border border-dashed border-slate-300 text-center text-xs text-slate-500">Silakan pilih minimal 1 kursi pada denah di atas untuk mengisi formulir data penumpang.</div>`;
            updateSummary();
            return;
        }

        const boardingOpts = (sel) => boardingPoints.map(p => `<option value="${p}" ${sel === p ? 'selected' : ''}>${p}</option>`).join('');
        const dropOffOpts = (sel) => dropOffPoints.map(p => `<option value="${p}" ${sel === p ? 'selected' : ''}>${p}</option>`).join('');

        passengersContainer.innerHTML = selectedSeats.map((seat, idx) => {
            const prev = saved[seat] || {};
            const namaVal = prev.nama || (idx === 0 ? defaultName : '');
            const telpVal = prev.telp || (idx === 0 ? defaultPhone : '');
            return `
            <div data-seat-card="${seat}" class="p-4 rounded-xl border border-slate-200 bg-slate-50/70 space-y-3">
                <div class="flex items-center justify-between border-b border-slate-200 pb-2">
                    <span class="text-xs font-bold text-slate-800">Penumpang #${idx + 1}</span>
                    <span class="px-2.5 py-0.5 rounded-lg bg-emerald-600 text-white text-xs font-bold">Kursi ${seat}</span>
                    <input type="hidden" name="passengers[${idx}][nomor_kursi]" value="${seat}">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nama Lengkap *</label>
                        <input type="text" data-field="nama" name="passengers[${idx}][nama_lengkap]" value="${namaVal}" required
                            placeholder="Sesuai KTP" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">No. Telepon / WhatsApp *</label>
                        <input type="text" data-field="telp" name="passengers[${idx}][no_telepon]" value="${telpVal}" required
                            placeholder="0812xxxxxxxx" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">No. Identitas (NIK / KTP) *</label>
                        <input type="text" data-field="nik" name="passengers[${idx}][nik]" value="${prev.nik || ''}" required minlength="8"
                            placeholder="16 digit NIK" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Boarding Point (Titik Naik) *</label>
                        <select data-field="boarding" name="passengers[${idx}][boarding_point]" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                            ${boardingOpts(prev.boarding)}
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Drop-off Point (Titik Turun) *</label>
                        <select data-field="dropoff" name="passengers[${idx}][drop_off_point]" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                            ${dropOffOpts(prev.dropoff)}
                        </select>
                    </div>
                </div>
            </div>`;
        }).join('');

        updateSummary();
    }

    seatButtons.forEach(btn => {
        if (btn.disabled) return;
        btn.addEventListener('click', () => {
            const seat = btn.dataset.seat;
            if (selectedSeats.includes(seat)) {
                selectedSeats = selectedSeats.filter(s => s !== seat);
                btn.classList.remove('bg-emerald-600', 'border-emerald-600', 'text-white');
                btn.classList.add('bg-white', 'border-slate-300', 'text-slate-700');
            } else {
                if (selectedSeats.length >= 6) {
                    alert('Maksimal 6 kursi per transaksi.');
                    return;
                }
                selectedSeats.push(seat);
                btn.classList.remove('bg-white', 'border-slate-300', 'text-slate-700');
                btn.classList.add('bg-emerald-600', 'border-emerald-600', 'text-white');
            }
            renderPassengerForms();
            if (promoInput.value.trim()) {
                checkPromo();
            }
        });
    });

    async function checkPromo() {
        const code = promoInput.value.trim();
        if (!code) {
            currentDiscount = 0;
            promoFeedback.textContent = '';
            updateSummary();
            return;
        }
        const subtotal = unitPrice * Math.max(1, selectedSeats.length);
        try {
            const res = await fetch('{{ route('client.promo.validate') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ kode_promo: code, subtotal })
            });
            const data = await res.json();
            if (res.ok && data.valid) {
                currentDiscount = data.discount;
                promoFeedback.className = 'text-[11px] mt-1 text-emerald-700 font-semibold';
                promoFeedback.textContent = `${data.message} (-${formatRp(data.discount)})`;
            } else {
                currentDiscount = 0;
                promoFeedback.className = 'text-[11px] mt-1 text-rose-600 font-semibold';
                promoFeedback.textContent = data.message || 'Kode promo tidak valid.';
            }
        } catch (e) {
            currentDiscount = 0;
        }
        updateSummary();
    }

    document.getElementById('applyPromoBtn').addEventListener('click', checkPromo);
    document.querySelectorAll('.promo-chip').forEach(chip => {
        chip.addEventListener('click', () => {
            promoInput.value = chip.dataset.promoCode;
            checkPromo();
        });
    });
});
</script>
@endsection
