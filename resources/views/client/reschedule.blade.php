@extends('layouts.client')

@section('title', 'Reschedule Tiket ' . $booking->kode_booking . ' — NusaBus')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="mb-5">
        <a href="{{ route('client.bookings.show', $booking->kode_booking) }}" class="text-xs font-semibold text-emerald-700 hover:underline">&larr; Kembali ke E-Tiket</a>
        <h1 class="text-2xl font-extrabold text-slate-900 mt-1">Reschedule Jadwal ({{ $booking->kode_booking }})</h1>
        <p class="text-xs text-slate-500 mt-1">
            Ketentuan: Reschedule maksimal <strong>H+3 dari jadwal awal</strong> (Batas: <strong>{{ $maxRescheduleDeadline->format('d M Y, H:i') }} WIB</strong>) &amp; menyesuaikan selisih tarif.
        </p>
    </div>

    @include('partials.flash')

    <div class="bg-white rounded-2xl border border-slate-200 p-5 mb-6 text-xs grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <div class="text-slate-500">Jadwal Saat Ini</div>
            <div class="font-bold text-slate-900 text-sm">{{ $booking->schedule->busRoute->kode_trayek }} &bull; {{ $booking->schedule->fleet->nama_po }}</div>
            <div>{{ $booking->schedule->waktu_keberangkatan->format('d M Y, H:i') }} WIB</div>
        </div>
        <div>
            <div class="text-slate-500">Jumlah Kursi</div>
            <div class="font-bold text-slate-900 text-sm">{{ $booking->passengers->count() }} Kursi ({{ $booking->passengers->pluck('nomor_kursi')->join(', ') }})</div>
        </div>
        <div>
            <div class="text-slate-500">Total Bayar Saat Ini (Setelah Diskon)</div>
            <div class="font-extrabold text-emerald-700 text-base">Rp {{ number_format($booking->total_setelah_diskon, 0, ',', '.') }}</div>
        </div>
    </div>

    @if ($availableSchedules->isEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center">
            <div class="font-bold text-slate-900">Tidak ada jadwal pengganti tersedia dalam batas H+3</div>
            <p class="text-xs text-slate-500 mt-1">Belum ada jadwal lain dengan kursi mencukupi sebelum {{ $maxRescheduleDeadline->format('d M Y, H:i') }} WIB.</p>
        </div>
    @else
        <form action="{{ route('client.bookings.reschedule.process', $booking->kode_booking) }}" method="POST" id="rescheduleForm" class="space-y-6">
            @csrf
            <input type="hidden" name="new_schedule_id" id="newScheduleIdInput" value="{{ old('new_schedule_id') }}">

            <div class="bg-white rounded-2xl border border-slate-200 p-5">
                <h2 class="text-sm font-bold text-slate-900 mb-3">1. Pilih Jadwal Baru (Maksimal H+3)</h2>
                <div class="space-y-3">
                    @foreach ($availableSchedules as $sched)
                        @php
                            $diff = $sched->selisih_tarif_preview;
                        @endphp
                        <label class="block cursor-pointer rounded-xl border border-slate-200 p-4 hover:border-emerald-500 transition schedule-option"
                            data-schedule='@json([
                                "id" => $sched->id,
                                "seats" => $sched->seat_codes_list,
                                "occupied" => $sched->occupied_seats_list,
                                "layout" => $sched->fleet->layout_kursi,
                                "boarding" => $sched->busRoute->boarding_points,
                                "dropoff" => $sched->busRoute->drop_off_points,
                                "diff" => $diff,
                            ])'>
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <input type="radio" name="schedule_radio" value="{{ $sched->id }}" class="text-emerald-600">
                                        <span class="px-2 py-0.5 rounded bg-slate-900 text-white text-[11px] font-bold">{{ $sched->busRoute->kode_trayek }}</span>
                                        <span class="font-bold text-slate-900 text-sm">{{ $sched->fleet->nama_po }} ({{ $sched->fleet->kelas_layanan }})</span>
                                    </div>
                                    <div class="text-xs text-slate-600 mt-1 ml-6">
                                        Berangkat: <strong>{{ $sched->waktu_keberangkatan->format('d M Y, H:i') }} WIB</strong> &bull;
                                        Estimasi Tiba: {{ $sched->estimasi_sampai->format('H:i') }} WIB &bull;
                                        Sisa {{ $sched->availableSeatCount() }} kursi
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-xs text-slate-500">Tarif Baru: Rp {{ number_format($sched->harga_tiket, 0, ',', '.') }}/kursi</div>
                                    <div class="text-xs font-extrabold {{ $diff > 0 ? 'text-rose-700' : ($diff < 0 ? 'text-emerald-700' : 'text-slate-700') }}">
                                        Selisih Tarif:
                                        @if ($diff > 0)
                                            +Rp {{ number_format($diff, 0, ',', '.') }} (Tambah Bayar)
                                        @elseif ($diff < 0)
                                            -Rp {{ number_format(abs($diff), 0, ',', '.') }} (Kelebihan Dikembalikan)
                                        @else
                                            Rp 0 (Sama)
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>

            <div id="seatPickerBox" class="hidden bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
                <h2 class="text-sm font-bold text-slate-900">2. Pilih {{ $booking->passengers->count() }} Kursi Baru &amp; Titik Naik/Turun</h2>
                <div id="rescheduleSeatGrid" class="max-w-sm mx-auto bg-slate-50 border border-slate-200 rounded-xl p-4 space-y-2"></div>
                <div id="selectedSeatsInputs"></div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Boarding Point Baru</label>
                        <select name="boarding_point" id="newBoardingSelect" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs"></select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Drop-off Point Baru</label>
                        <select name="drop_off_point" id="newDropoffSelect" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs"></select>
                    </div>
                </div>

                <button type="submit" id="confirmRescheduleBtn" disabled
                    class="w-full py-3 rounded-xl bg-sky-600 hover:bg-sky-700 disabled:bg-slate-300 text-white font-bold text-sm">
                    Konfirmasi Reschedule
                </button>
            </div>
        </form>

        <script>
        document.addEventListener('DOMContentLoaded', () => {
            const requiredCount = {{ $booking->passengers->count() }};
            const seatPickerBox = document.getElementById('seatPickerBox');
            const seatGrid = document.getElementById('rescheduleSeatGrid');
            const seatInputs = document.getElementById('selectedSeatsInputs');
            const scheduleIdInput = document.getElementById('newScheduleIdInput');
            const confirmBtn = document.getElementById('confirmRescheduleBtn');
            const boardingSel = document.getElementById('newBoardingSelect');
            const dropoffSel = document.getElementById('newDropoffSelect');

            let chosenSeats = [];

            function syncSeatInputs() {
                seatInputs.innerHTML = chosenSeats.map(s => `<input type="hidden" name="seats[]" value="${s}">`).join('');
                confirmBtn.disabled = chosenSeats.length !== requiredCount;
            }

            document.querySelectorAll('.schedule-option').forEach(opt => {
                opt.addEventListener('click', () => {
                    const data = JSON.parse(opt.dataset.schedule);
                    scheduleIdInput.value = data.id;
                    opt.querySelector('input[type="radio"]').checked = true;
                    chosenSeats = [];
                    seatPickerBox.classList.remove('hidden');

                    boardingSel.innerHTML = (data.boarding || []).map(p => `<option value="${p}">${p}</option>`).join('');
                    dropoffSel.innerHTML = (data.dropoff || []).map(p => `<option value="${p}">${p}</option>`).join('');

                    const cols = data.layout === '2-1' ? 3 : 4;
                    let html = '';
                    for (let i = 0; i < data.seats.length; i += cols) {
                        const row = data.seats.slice(i, i + cols);
                        html += '<div class="flex items-center justify-center gap-2">' + row.map((seat, idx) => {
                            const occ = data.occupied.includes(seat);
                            const gap = idx === 2 ? '<div class="w-5"></div>' : '';
                            return gap + `<button type="button" data-rseat="${seat}" ${occ ? 'disabled' : ''} class="rseat-btn w-11 h-10 rounded-lg text-xs font-bold border ${occ ? 'bg-slate-400 text-white border-slate-400 cursor-not-allowed' : 'bg-white border-slate-300 text-slate-700 hover:border-sky-500'}">${seat}</button>`;
                        }).join('') + '</div>';
                    }
                    seatGrid.innerHTML = html;

                    seatGrid.querySelectorAll('.rseat-btn').forEach(btn => {
                        if (btn.disabled) return;
                        btn.addEventListener('click', () => {
                            const s = btn.dataset.rseat;
                            if (chosenSeats.includes(s)) {
                                chosenSeats = chosenSeats.filter(x => x !== s);
                                btn.classList.remove('bg-sky-600', 'text-white', 'border-sky-600');
                                btn.classList.add('bg-white', 'text-slate-700', 'border-slate-300');
                            } else {
                                if (chosenSeats.length >= requiredCount) {
                                    alert(`Pilih tepat ${requiredCount} kursi.`);
                                    return;
                                }
                                chosenSeats.push(s);
                                btn.classList.remove('bg-white', 'text-slate-700', 'border-slate-300');
                                btn.classList.add('bg-sky-600', 'text-white', 'border-sky-600');
                            }
                            syncSeatInputs();
                        });
                    });
                    syncSeatInputs();
                });
            });
        });
        </script>
    @endif
</div>
@endsection
