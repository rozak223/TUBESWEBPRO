@extends('layouts.admin')

@section('title', ($promo->exists ? 'Edit' : 'Tambah') . ' Promo — Admin NusaBus')
@section('header', ($promo->exists ? 'Edit' : 'Tambah') . ' Kode Promo')

@section('content')
<div class="max-w-xl bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
    <form action="{{ $promo->exists ? route('admin.promos.update', $promo) : route('admin.promos.store') }}" method="POST" class="space-y-4 text-sm">
        @csrf
        @if ($promo->exists) @method('PUT') @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Kode Promo *</label>
                <input type="text" name="kode_promo" value="{{ old('kode_promo', $promo->kode_promo) }}" required placeholder="HEMAT10"
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm uppercase">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nama Promo *</label>
                <input type="text" name="nama_promo" value="{{ old('nama_promo', $promo->nama_promo) }}" required placeholder="Diskon Akhir Tahun 10%"
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Tipe Potongan *</label>
                <select name="tipe" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <option value="percent" @selected(old('tipe', $promo->tipe) === 'percent')>Persentase (%)</option>
                    <option value="fixed" @selected(old('tipe', $promo->tipe) === 'fixed')>Nominal Tetap (Rp)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nilai (% atau Rp) *</label>
                <input type="number" name="nilai" value="{{ old('nilai', $promo->nilai) }}" required min="1"
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Maksimal Diskon (Rp, opsional untuk persentase)</label>
            <input type="number" name="maks_diskon" value="{{ old('maks_diskon', $promo->maks_diskon) }}" min="0"
                class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>

        <label class="flex items-center gap-2 text-xs font-semibold text-slate-700">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $promo->is_active))>
            <span>Promo Aktif</span>
        </label>

        <div class="flex gap-2 pt-2">
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">Simpan Promo</button>
            <a href="{{ route('admin.promos.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold text-slate-600">Batal</a>
        </div>
    </form>
</div>
@endsection
