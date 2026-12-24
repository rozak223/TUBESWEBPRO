@extends('layouts.admin')

@section('title', ($agent->exists ? 'Edit' : 'Tambah') . ' Agen — Admin NusaBus')
@section('header', ($agent->exists ? 'Edit' : 'Tambah') . ' Data Agen & Petugas')

@section('content')
<div class="max-w-xl bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
    <form action="{{ $agent->exists ? route('admin.agents.update', $agent) : route('admin.agents.store') }}" method="POST" class="space-y-4 text-sm">
        @csrf
        @if ($agent->exists) @method('PUT') @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Kode Agen *</label>
                <input type="text" name="kode_agen" value="{{ old('kode_agen', $agent->kode_agen) }}" required placeholder="AGN-BDG-01"
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm uppercase">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nama Petugas *</label>
                <input type="text" name="nama_petugas" value="{{ old('nama_petugas', $agent->nama_petugas) }}" required placeholder="Rizky Pratama"
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Wilayah Agen *</label>
            <input type="text" name="wilayah_agen" value="{{ old('wilayah_agen', $agent->wilayah_agen) }}" required placeholder="Bandung — Terminal Leuwi Panjang"
                class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Persentase Komisi % (Opsional)</label>
                <input type="number" step="0.1" min="0" max="50" name="persentase_komisi" value="{{ old('persentase_komisi', $agent->persentase_komisi) }}"
                    placeholder="Contoh: 5.0"
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">No. Telepon (Opsional)</label>
                <input type="text" name="no_telepon" value="{{ old('no_telepon', $agent->no_telepon) }}" placeholder="0812..."
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <label class="flex items-center gap-2 text-xs font-semibold text-slate-700">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $agent->is_active))>
            <span>Agen Aktif</span>
        </label>

        <div class="flex gap-2 pt-2">
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">Simpan Agen</button>
            <a href="{{ route('admin.agents.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold text-slate-600">Batal</a>
        </div>
    </form>
</div>
@endsection
