@extends('layouts.client')

@section('title', 'Cek Kode Booking — NusaBus')

@section('content')
<div class="max-w-lg mx-auto px-4 py-12">
    @include('partials.flash')

    <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm">
        <h1 class="text-2xl font-extrabold text-slate-900">Cek Status &amp; E-Tiket</h1>
        <p class="text-xs text-slate-500 mt-1">Masukkan Kode Booking Anda untuk melihat E-Tiket, melakukan pembayaran, atau mengajukan Refund &amp; Reschedule.</p>

        <form action="{{ route('client.bookings.lookup.submit') }}" method="POST" class="mt-6 space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Kode Booking</label>
                <input type="text" name="kode_booking" value="{{ old('kode_booking') }}" required
                    placeholder="Contoh: BK-261217-DEMO1"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm uppercase font-mono focus:border-emerald-500 outline-none">
            </div>

            <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm shadow-sm transition">
                Cari E-Tiket
            </button>
        </form>
    </div>
</div>
@endsection
