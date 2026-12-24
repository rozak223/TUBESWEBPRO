@extends('layouts.admin')

@section('title', 'Pemesanan Loket (POS) — Admin NusaBus')
@section('header', 'Input Pemesanan Tiket Loket / Agen (POS)')

@section('content')
<form action="{{ route('admin.bookings.store') }}" method="POST" class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    @csrf

    <div class="lg:col-span-7 space-y-5">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <label class="block text-xs font-bold text-slate-700 mb-1.5">1. Pilih Jadwal Keberangkatan *</label>
            <select name="schedule_id" id="posScheduleSelect" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                @foreach ($schedules as $s)
                    <option value="{{ $s->id }}" @selected($selectedScheduleId == $s->id)>
                        [{{ $s->busRoute->kode_trayek }}] {{ $s->fleet->nama_po }} ({{ $s->fleet->kelas_layanan }}) — {{ $s->waktu_keberangkatan->format('d M Y H:i') }} — Rp {{ number_format($s->harga_tiket, 0, ',', '.') }}
                    </option>
                @endforeach
            </select>

            <div class="mt-4">
                <div class="text-xs font-bold text-slate-700 mb-2">2. Pilih Kursi Tersedia</div>
                <div id="posSeatGrid" class="max-w-sm mx-auto bg-slate-50 border border-slate-200 rounded-xl p-4 space-y-2"></div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <h2 class="text-sm font-bold text-slate-900 mb-3">3. Data Penumpang</h2>
            <div id="posPassengers" class="space-y-3 text-xs text-slate-500">Pilih minimal 1 kursi pada denah di atas.</div>
        </div>
    </div>

    <div class="lg:col-span-5">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4 text-sm">
            <h2 class="text-sm font-bold text-slate-900">4. Agen, Diskon &amp; Pembayaran</h2>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Agen &amp; Petugas</label>
                <select name="agent_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Tanpa Agen (Loket Pusat)</option>
                    @foreach ($agents as $ag)
                        <option value="{{ $ag->id }}">[{{ $ag->kode_agen }}] {{ $ag->nama_petugas }} — {{ $ag->wilayah_agen }} ({{ $ag->persentase_komisi ?? 0 }}%)</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kode Promo (Opsional)</label>
                    <input type="text" name="kode_promo" placeholder="HEMAT10" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm uppercase">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Diskon Manual Rp</label>
                    <input type="number" name="diskon_manual" id="posDiscountInput" value="0" min="0" step="1000" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Metode Pembayaran</label>
                <select name="metode_pembayaran" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($paymentMethods as $m)
                        <option value="{{ $m }}" @selected($m === 'Tunai / Loket Agen')>{{ $m }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Status Pembayaran Awal</label>
                <select name="status_pembayaran" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <option value="paid">Lunas (Langsung Terbit E-Tiket)</option>
                    <option value="pending">Menunggu Pembayaran</option>
                </select>
            </div>

            <div class="pt-3 border-t border-slate-200 space-y-1.5 text-xs">
                <div class="flex justify-between"><span>Harga Satuan:</span><strong id="posUnitPrice">Rp 0</strong></div>
                <div class="flex justify-between"><span>Total Bayar:</span><strong id="posSubtotal">Rp 0</strong></div>
                <div class="flex justify-between text-emerald-700 text-sm pt-1 border-t">
                    <span>Total Setelah Diskon:</span><strong id="posFinal">Rp 0</strong>
                </div>
            </div>

            <button type="submit" id="posSubmitBtn" disabled class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:bg-slate-300 text-white font-bold text-sm">
                Simpan Transaksi Loket
            </button>
        </div>
    </div>
</form>

@php
    $schedulesPayload = $schedules->mapWithKeys(fn ($s) => [
        $s->id => [
            'price' => (int) $s->harga_tiket,
            'layout' => $s->fleet->layout_kursi,
            'seats' => $s->seat_codes,
            'occupied' => $s->occupied_list,
            'boarding' => $s->busRoute->boarding_points,
            'dropoff' => $s->busRoute->drop_off_points,
        ]
    ]);
@endphp

<script>
document.addEventListener('DOMContentLoaded', () => {
    const schedulesMap = @json($schedulesPayload);
    const scheduleSelect = document.getElementById('posScheduleSelect');
    const seatGrid = document.getElementById('posSeatGrid');
    const passengersBox = document.getElementById('posPassengers');
    const discountInput = document.getElementById('posDiscountInput');
    const submitBtn = document.getElementById('posSubmitBtn');

    let selected = [];
    const rp = (n) => 'Rp ' + Number(n).toLocaleString('id-ID');

    function currentSched() {
        return schedulesMap[scheduleSelect.value];
    }

    function updatePrices() {
        const s = currentSched();
        if (!s) return;
        const sub = s.price * selected.length;
        const disc = Math.min(Number(discountInput.value || 0), sub);
        document.getElementById('posUnitPrice').textContent = rp(s.price);
        document.getElementById('posSubtotal').textContent = rp(sub);
        document.getElementById('posFinal').textContent = rp(Math.max(0, sub - disc));
        submitBtn.disabled = selected.length === 0;
    }

    function renderPassengers() {
        const s = currentSched();
        if (!s || selected.length === 0) {
            passengersBox.innerHTML = 'Pilih minimal 1 kursi pada denah di atas.';
            updatePrices();
            return;
        }
        const bOpts = (s.boarding || []).map(p => `<option value="${p}">${p}</option>`).join('');
        const dOpts = (s.dropoff || []).map(p => `<option value="${p}">${p}</option>`).join('');

        passengersBox.innerHTML = selected.map((seat, idx) => `
            <div class="p-3 rounded-xl border border-slate-200 bg-slate-50 space-y-2">
                <div class="font-bold text-slate-900">Penumpang #${idx + 1} — Kursi ${seat}</div>
                <input type="hidden" name="passengers[${idx}][nomor_kursi]" value="${seat}">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                    <input type="text" name="passengers[${idx}][nama_lengkap]" required placeholder="Nama Lengkap" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                    <input type="text" name="passengers[${idx}][no_telepon]" required placeholder="No. HP / WA" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                    <input type="text" name="passengers[${idx}][nik]" required minlength="8" placeholder="NIK / KTP" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <select name="passengers[${idx}][boarding_point]" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">${bOpts}</select>
                    <select name="passengers[${idx}][drop_off_point]" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">${dOpts}</select>
                </div>
            </div>
        `).join('');
        updatePrices();
    }

    function renderGrid() {
        const s = currentSched();
        selected = [];
        if (!s) return;
        const cols = s.layout === '2-1' ? 3 : 4;
        let html = '';
        for (let i = 0; i < s.seats.length; i += cols) {
            const row = s.seats.slice(i, i + cols);
            html += '<div class="flex justify-center gap-2">' + row.map((seat, idx) => {
                const occ = s.occupied.includes(seat);
                const gap = idx === 2 ? '<div class="w-4"></div>' : '';
                return gap + `<button type="button" data-pseat="${seat}" ${occ ? 'disabled' : ''} class="pseat-btn w-10 h-9 rounded-lg text-xs font-bold border ${occ ? 'bg-slate-400 text-white border-slate-400 cursor-not-allowed' : 'bg-white border-slate-300 text-slate-700'}">${seat}</button>`;
            }).join('') + '</div>';
        }
        seatGrid.innerHTML = html;
        seatGrid.querySelectorAll('.pseat-btn').forEach(btn => {
            if (btn.disabled) return;
            btn.addEventListener('click', () => {
                const seat = btn.dataset.pseat;
                if (selected.includes(seat)) {
                    selected = selected.filter(x => x !== seat);
                    btn.classList.remove('bg-emerald-600', 'text-white', 'border-emerald-600');
                } else if (selected.length < 6) {
                    selected.push(seat);
                    btn.classList.add('bg-emerald-600', 'text-white', 'border-emerald-600');
                }
                renderPassengers();
            });
        });
        renderPassengers();
    }

    scheduleSelect.addEventListener('change', renderGrid);
    discountInput.addEventListener('input', updatePrices);
    renderGrid();
});
</script>
@endsection
