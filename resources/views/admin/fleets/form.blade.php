@extends('layouts.admin')

@section('title', ($fleet->exists ? 'Edit' : 'Tambah') . ' Armada — Admin NusaBus')
@section('header', ($fleet->exists ? 'Edit' : 'Tambah') . ' Data Armada Bus')

@section('content')
<div class="max-w-2xl bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
    <form action="{{ $fleet->exists ? route('admin.fleets.update', $fleet) : route('admin.fleets.store') }}" method="POST" class="space-y-4 text-sm">
        @csrf
        @if ($fleet->exists) @method('PUT') @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nama PO *</label>
                <input type="text" name="nama_po" value="{{ old('nama_po', $fleet->nama_po) }}" required placeholder="PO Nusantara Jaya"
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">No. Lambung *</label>
                <input type="text" name="no_lambung" value="{{ old('no_lambung', $fleet->no_lambung) }}" required placeholder="NJ-012"
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm uppercase">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Polisi *</label>
                <input type="text" name="nomor_polisi" value="{{ old('nomor_polisi', $fleet->nomor_polisi) }}" required placeholder="D 7812 AB"
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm uppercase">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Kelas Layanan *</label>
                <select name="kelas_layanan" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    @foreach (['Ekonomi AC', 'Bisnis', 'Eksekutif', 'VIP', 'Sleeper'] as $cls)
                        <option value="{{ $cls }}" @selected(old('kelas_layanan', $fleet->kelas_layanan) === $cls)>{{ $cls }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Kapasitas Kursi *</label>
                <input type="number" name="kapasitas_kursi" value="{{ old('kapasitas_kursi', $fleet->kapasitas_kursi) }}" min="8" max="60" required
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Layout Kursi *</label>
                <select name="layout_kursi" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <option value="2-2" @selected(old('layout_kursi', $fleet->layout_kursi) === '2-2')>2-2 (Standar / Eksekutif)</option>
                    <option value="2-1" @selected(old('layout_kursi', $fleet->layout_kursi) === '2-1')>2-1 (VIP / Sleeper)</option>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Fasilitas (pisahkan dengan koma)</label>
            <input type="text" name="fasilitas_text" value="{{ old('fasilitas_text', implode(', ', $fleet->fasilitas ?? [])) }}"
                placeholder="AC, WiFi, USB Port, Toilet, Selimut"
                class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>

        <label class="flex items-center gap-2 text-xs font-semibold text-slate-700">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $fleet->is_active))>
            <span>Armada Aktif Beroperasi</span>
        </label>

        <div class="flex gap-2 pt-2">
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">Simpan Armada</button>
            <a href="{{ route('admin.fleets.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold text-slate-600">Batal</a>
        </div>
    </form>
</div>
@endsection
