@extends('layouts.admin')

@section('title', ($route->exists ? 'Edit' : 'Tambah') . ' Trayek — Admin NusaBus')
@section('header', ($route->exists ? 'Edit' : 'Tambah') . ' Trayek / Rute')

@section('content')
<div class="max-w-2xl bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
    <form action="{{ $route->exists ? route('admin.routes.update', $route) : route('admin.routes.store') }}" method="POST" class="space-y-4 text-sm">
        @csrf
        @if ($route->exists) @method('PUT') @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Kode Trayek *</label>
                <input type="text" name="kode_trayek" value="{{ old('kode_trayek', $route->kode_trayek) }}" required placeholder="BD - JKT"
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm uppercase">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Durasi Perjalanan (menit) *</label>
                <input type="number" name="durasi_menit" value="{{ old('durasi_menit', $route->durasi_menit) }}" required min="15"
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Kota Asal *</label>
                <input type="text" name="kota_asal" value="{{ old('kota_asal', $route->kota_asal) }}" required placeholder="Bandung"
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Kota Tujuan *</label>
                <input type="text" name="kota_tujuan" value="{{ old('kota_tujuan', $route->kota_tujuan) }}" required placeholder="Jakarta"
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Daftar Boarding Points (pisahkan koma / baris baru) *</label>
            <textarea name="boarding_points_text" rows="2" required placeholder="Terminal Leuwi Panjang, Pool Pasteur, Pool Buah Batu"
                class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('boarding_points_text', implode(', ', $route->boarding_points ?? [])) }}</textarea>
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Daftar Drop-off Points (pisahkan koma / baris baru) *</label>
            <textarea name="drop_off_points_text" rows="2" required placeholder="Terminal Kampung Rambutan, Pool Cikarang, Terminal Pulo Gebang"
                class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('drop_off_points_text', implode(', ', $route->drop_off_points ?? [])) }}</textarea>
        </div>

        <label class="flex items-center gap-2 text-xs font-semibold text-slate-700">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $route->is_active))>
            <span>Trayek Aktif</span>
        </label>

        <div class="flex gap-2 pt-2">
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">Simpan Trayek</button>
            <a href="{{ route('admin.routes.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold text-slate-600">Batal</a>
        </div>
    </form>
</div>
@endsection
