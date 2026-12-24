@extends('layouts.client')

@section('title', 'Jadwal & Rute Bus — NusaBus')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    @include('partials.flash')

    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm mb-6">
        <form action="{{ route('client.schedules') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Kode Trayek</label>
                <select name="kode_trayek" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Semua Trayek</option>
                    @foreach ($routes as $r)
                        <option value="{{ $r->kode_trayek }}" @selected(request('kode_trayek') === $r->kode_trayek)>
                            {{ $r->kode_trayek }} ({{ $r->kota_asal }} - {{ $r->kota_tujuan }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Kota Asal</label>
                <select name="kota_asal" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Semua</option>
                    @foreach ($origins as $origin)
                        <option value="{{ $origin }}" @selected(request('kota_asal') === $origin)>{{ $origin }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Kota Tujuan</label>
                <select name="kota_tujuan" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Semua</option>
                    @foreach ($destinations as $dest)
                        <option value="{{ $dest }}" @selected(request('kota_tujuan') === $dest)>{{ $dest }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Tanggal</label>
                <input type="date" name="tanggal" value="{{ request('tanggal') }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Kelas &amp; Urutan</label>
                <div class="grid grid-cols-2 gap-1.5">
                    <select name="kelas_layanan" class="rounded-xl border border-slate-300 px-2 py-2 text-xs">
                        <option value="">Semua Kelas</option>
                        @foreach ($classes as $cls)
                            <option value="{{ $cls }}" @selected(request('kelas_layanan') === $cls)>{{ $cls }}</option>
                        @endforeach
                    </select>
                    <select name="sort" class="rounded-xl border border-slate-300 px-2 py-2 text-xs">
                        <option value="earliest" @selected(request('sort', 'earliest') === 'earliest')>Tercepat</option>
                        <option value="cheapest" @selected(request('sort') === 'cheapest')>Termurah</option>
                        <option value="expensive" @selected(request('sort') === 'expensive')>Termahal</option>
                    </select>
                </div>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 py-2 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold">Filter</button>
                <a href="{{ route('client.schedules') }}" class="py-2 px-3 rounded-xl border border-slate-300 text-xs font-semibold text-slate-600 flex items-center">Reset</a>
            </div>
        </form>
    </div>

    <div class="flex items-center justify-between mb-4">
        <h1 class="text-xl font-extrabold text-slate-900">Jadwal Bus Tersedia ({{ $schedules->count() }})</h1>
        <span class="text-xs text-slate-500">Min. {{ $minSeats }} kursi tersedia</span>
    </div>

    <div class="space-y-4">
        @forelse ($schedules as $schedule)
            @php $sisa = $schedule->availableSeatCount(); @endphp
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:border-emerald-400 transition">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-center">
                    <div class="lg:col-span-4">
                        <div class="flex items-center gap-2 mb-1.5">
                            <span class="px-2.5 py-0.5 rounded-md bg-slate-900 text-white text-xs font-bold">{{ $schedule->busRoute->kode_trayek }}</span>
                            <span class="px-2.5 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-semibold">{{ $schedule->fleet->kelas_layanan }}</span>
                        </div>
                        <div class="font-extrabold text-slate-900 text-lg">{{ $schedule->fleet->nama_po }}</div>
                        <div class="text-xs text-slate-500">No. Lambung: <strong>{{ $schedule->fleet->no_lambung }}</strong> &bull; Nopol: <strong>{{ $schedule->fleet->nomor_polisi }}</strong></div>
                        @if (!empty($schedule->fleet->fasilitas))
                            <div class="flex flex-wrap gap-1.5 mt-2">
                                @foreach ($schedule->fleet->fasilitas as $fas)
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[11px]">{{ $fas }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="lg:col-span-5 grid grid-cols-3 items-center gap-2 bg-slate-50 rounded-xl p-3.5 border border-slate-100">
                        <div>
                            <div class="text-xs text-slate-500">Berangkat</div>
                            <div class="text-lg font-extrabold text-slate-900">{{ $schedule->waktu_keberangkatan->format('H:i') }} WIB</div>
                            <div class="text-xs font-semibold text-slate-700">{{ $schedule->busRoute->kota_asal }}</div>
                            <div class="text-[11px] text-slate-400">{{ $schedule->waktu_keberangkatan->format('d M Y') }}</div>
                        </div>
                        <div class="text-center">
                            <div class="text-xs font-bold text-emerald-700">{{ $schedule->formattedDuration() }}</div>
                            <div class="h-0.5 bg-slate-300 my-1.5"></div>
                            <div class="text-[11px] text-slate-500">Langsung</div>
                        </div>
                        <div class="text-right">
                            <div class="text-xs text-slate-500">Estimasi Tiba</div>
                            <div class="text-lg font-extrabold text-slate-900">{{ $schedule->estimasi_sampai->format('H:i') }} WIB</div>
                            <div class="text-xs font-semibold text-slate-700">{{ $schedule->busRoute->kota_tujuan }}</div>
                            <div class="text-[11px] text-slate-400">{{ $schedule->estimasi_sampai->format('d M Y') }}</div>
                        </div>
                    </div>

                    <div class="lg:col-span-3 flex lg:flex-col items-center lg:items-end justify-between gap-2">
                        <div class="lg:text-right">
                            <div class="text-xs text-slate-500">Harga Satuan / Kursi</div>
                            <div class="text-2xl font-extrabold text-emerald-700">Rp {{ number_format($schedule->harga_tiket, 0, ',', '.') }}</div>
                            <div class="text-xs text-slate-500">Tersedia <strong class="text-slate-900">{{ $sisa }}</strong> dari {{ $schedule->fleet->kapasitas_kursi }} kursi</div>
                        </div>
                        <a href="{{ route('client.bookings.create', $schedule) }}"
                            class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-sm transition">
                            Pesan &amp; Pilih Kursi
                        </a>
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center">
                <div class="text-slate-900 font-bold text-base">Tidak ada jadwal yang sesuai filter Anda</div>
                <p class="text-xs text-slate-500 mt-1">Coba ubah tanggal atau reset filter untuk melihat semua jadwal tersedia.</p>
                <a href="{{ route('client.schedules') }}" class="inline-block mt-4 px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold">Lihat Semua Jadwal</a>
            </div>
        @endforelse
    </div>
</div>
@endsection
