@extends('layouts.client')

@section('title', 'NusaBus — Pemesanan Tiket Bus Antar Kota')

@section('content')
<!-- Hero Section -->
<section class="relative bg-gradient-to-br from-slate-900 via-emerald-950 to-slate-900 text-white overflow-hidden">
    <div class="absolute inset-0 opacity-15" style="background-image: radial-gradient(#34d399 1px, transparent 1px); background-size: 24px 24px;"></div>
    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 lg:py-20">
        <div class="max-w-3xl">
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/20 border border-emerald-400/30 text-emerald-300 text-xs font-semibold mb-4">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                Pemesanan Tiket Bus Resmi • Pilih Kursi Real-Time
            </span>
            <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight leading-tight">
                Perjalanan Antar Kota Lebih Mudah, Nyaman, dan Terjadwal.
            </h1>
            <p class="mt-4 text-slate-300 text-base sm:text-lg leading-relaxed">
                Cari trayek bus favorit, pilih nomor kursi langsung dari denah armada, tentukan boarding &amp; drop-off point, dan kelola refund atau reschedule secara transparan.
            </p>
        </div>

        <!-- Search Box -->
        <div class="mt-8 bg-white text-slate-800 rounded-2xl shadow-xl p-5 sm:p-6 border border-slate-200">
            <form action="{{ route('client.schedules') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3.5 items-end">
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Kota Asal</label>
                    <select name="kota_asal" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-slate-50 focus:bg-white focus:border-emerald-500 outline-none">
                        <option value="">Semua Kota Asal</option>
                        @foreach ($origins as $origin)
                            <option value="{{ $origin }}">{{ $origin }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Kota Tujuan</label>
                    <select name="kota_tujuan" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-slate-50 focus:bg-white focus:border-emerald-500 outline-none">
                        <option value="">Semua Kota Tujuan</option>
                        @foreach ($destinations as $dest)
                            <option value="{{ $dest }}">{{ $dest }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Tanggal Berangkat</label>
                    <input type="date" name="tanggal" min="{{ now()->format('Y-m-d') }}"
                        class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-slate-50 focus:bg-white focus:border-emerald-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Kelas Layanan</label>
                    <select name="kelas_layanan" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-slate-50 focus:bg-white focus:border-emerald-500 outline-none">
                        <option value="">Semua Kelas</option>
                        @foreach ($classes as $cls)
                            <option value="{{ $cls }}">{{ $cls }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Jumlah Kursi</label>
                    <select name="kursi" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-slate-50 focus:bg-white focus:border-emerald-500 outline-none">
                        @for ($i = 1; $i <= 6; $i++)
                            <option value="{{ $i }}">{{ $i }} Kursi</option>
                        @endfor
                    </select>
                </div>
                <div>
                    <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm shadow-sm transition">
                        Cari Jadwal Bus
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-8">
    @include('partials.flash')

    <!-- Quick Lookup & Promo Strip -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mt-4">
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Trayek Populer</h2>
                    <p class="text-xs text-slate-500">Klik kode trayek untuk melihat jadwal keberangkatan tersedia</p>
                </div>
                <a href="{{ route('client.schedules') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Lihat semua &rarr;</a>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                @foreach ($routes as $route)
                    <a href="{{ route('client.schedules', ['kode_trayek' => $route->kode_trayek]) }}"
                        class="group p-3.5 rounded-xl border border-slate-200 hover:border-emerald-500 hover:bg-emerald-50/40 transition">
                        <div class="flex items-center justify-between">
                            <span class="px-2 py-0.5 rounded-md bg-slate-900 text-white text-[11px] font-bold">{{ $route->kode_trayek }}</span>
                            <span class="text-[11px] text-slate-500">{{ $route->formattedDuration() }}</span>
                        </div>
                        <div class="mt-2 font-bold text-sm text-slate-900 group-hover:text-emerald-800">
                            {{ $route->kota_asal }} &rarr; {{ $route->kota_tujuan }}
                        </div>
                        <div class="text-[11px] text-slate-500 mt-1 truncate">
                            Naik: {{ implode(', ', array_slice($route->boarding_points ?? [], 0, 2)) }}
                        </div>
                    </a>
                @endforeach
            </div>
        </div>

        <div class="bg-gradient-to-br from-amber-50 to-orange-50 rounded-2xl border border-amber-200 p-6 flex flex-col justify-between">
            <div>
                <span class="px-2.5 py-1 rounded-full bg-amber-200/70 text-amber-900 text-[11px] font-bold">Promo &amp; Potongan Harga</span>
                <h3 class="text-lg font-bold text-slate-900 mt-3">Gunakan Kode Promo Saat Checkout</h3>
                <div class="mt-3 space-y-2">
                    @forelse ($promos as $promo)
                        <div class="bg-white/90 rounded-xl px-3 py-2 border border-amber-200 flex items-center justify-between text-xs">
                            <div>
                                <div class="font-bold text-slate-900">{{ $promo->kode_promo }}</div>
                                <div class="text-slate-500">{{ $promo->nama_promo }}</div>
                            </div>
                            <span class="font-bold text-emerald-700">
                                {{ $promo->tipe === 'percent' ? $promo->nilai . '%' : 'Rp ' . number_format($promo->nilai, 0, ',', '.') }}
                            </span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-600">Belum ada promo aktif saat ini.</p>
                    @endforelse
                </div>
            </div>

            <div class="mt-4 pt-4 border-t border-amber-200/70">
                <a href="{{ route('client.bookings.lookup') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-amber-900 hover:underline">
                    Sudah punya Kode Booking? Cek E-Tiket / Refund / Reschedule &rarr;
                </a>
            </div>
        </div>
    </div>

    <!-- Upcoming Schedules -->
    <section class="mt-10">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900">Jadwal Keberangkatan Terdekat</h2>
                <p class="text-xs text-slate-500">Pilih jadwal dan langsung tentukan nomor kursi Anda</p>
            </div>
            <a href="{{ route('client.schedules') }}" class="px-4 py-2 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                Semua Jadwal
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($upcomingSchedules as $schedule)
                @php $sisa = $schedule->availableSeatCount(); @endphp
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:shadow-md transition flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 text-xs font-bold">
                                {{ $schedule->busRoute->kode_trayek }}
                            </span>
                            <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-xs font-semibold">
                                {{ $schedule->fleet->kelas_layanan }}
                            </span>
                        </div>

                        <div class="mt-3">
                            <div class="font-bold text-slate-900 text-base">{{ $schedule->fleet->nama_po }}</div>
                            <div class="text-xs text-slate-500">Lambung {{ $schedule->fleet->no_lambung }} &bull; {{ $schedule->fleet->nomor_polisi }}</div>
                        </div>

                        <div class="mt-4 grid grid-cols-3 items-center gap-2 bg-slate-50 rounded-xl p-3 border border-slate-100 text-xs">
                            <div>
                                <div class="font-extrabold text-slate-900 text-sm">{{ $schedule->waktu_keberangkatan->format('H:i') }}</div>
                                <div class="text-slate-600 font-medium">{{ $schedule->busRoute->kota_asal }}</div>
                                <div class="text-[11px] text-slate-400">{{ $schedule->waktu_keberangkatan->format('d M Y') }}</div>
                            </div>
                            <div class="text-center">
                                <div class="text-[11px] font-semibold text-emerald-700">{{ $schedule->formattedDuration() }}</div>
                                <div class="h-0.5 bg-slate-300 my-1 relative">
                                    <span class="absolute -top-1 right-0 w-2 h-2 rounded-full bg-emerald-600"></span>
                                </div>
                                <div class="text-[10px] text-slate-400">Estimasi</div>
                            </div>
                            <div class="text-right">
                                <div class="font-extrabold text-slate-900 text-sm">{{ $schedule->estimasi_sampai->format('H:i') }}</div>
                                <div class="text-slate-600 font-medium">{{ $schedule->busRoute->kota_tujuan }}</div>
                                <div class="text-[11px] text-slate-400">{{ $schedule->estimasi_sampai->format('d M Y') }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between">
                        <div>
                            <div class="text-xs text-slate-500">Sisa <strong class="{{ $sisa > 5 ? 'text-emerald-700' : 'text-amber-600' }}">{{ $sisa }} kursi</strong></div>
                            <div class="text-lg font-extrabold text-slate-900">Rp {{ number_format($schedule->harga_tiket, 0, ',', '.') }}</div>
                        </div>
                        @if ($sisa > 0)
                            <a href="{{ route('client.bookings.create', $schedule) }}"
                                class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition">
                                Pilih Kursi
                            </a>
                        @else
                            <span class="px-3 py-2 rounded-xl bg-slate-200 text-slate-500 text-xs font-bold">Penuh</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <!-- Policy Summary Banner -->
    <section class="mt-12 bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm">
        <h2 class="text-lg font-extrabold text-slate-900 mb-4">Ketentuan Refund &amp; Reschedule Tiket</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
            <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200">
                <div class="font-bold text-emerald-900">Refund H-3 (&ge; 72 Jam): 100%</div>
                <p class="text-xs text-emerald-800 mt-1">Pembatalan minimal 3 hari sebelum jadwal keberangkatan berhak atas pengembalian dana penuh 100%.</p>
            </div>
            <div class="p-4 rounded-xl bg-rose-50 border border-rose-200">
                <div class="font-bold text-rose-900">Refund &lt; H-1 (&lt; 24 Jam): Hangus</div>
                <p class="text-xs text-rose-800 mt-1">Pengajuan refund kurang dari H-1 sebelum berangkat dinyatakan hangus (0%). Antara H-3 s.d. H-1 berlaku refund 50%.</p>
            </div>
            <div class="p-4 rounded-xl bg-sky-50 border border-sky-200">
                <div class="font-bold text-sky-900">Reschedule Maksimal H+3</div>
                <p class="text-xs text-sky-800 mt-1">Perubahan jadwal maksimal H+3 dari jadwal awal dan otomatis menyesuaikan selisih tarif jadwal baru.</p>
            </div>
        </div>
    </section>
</div>
@endsection
