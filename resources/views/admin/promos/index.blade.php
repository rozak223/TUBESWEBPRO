@extends('layouts.admin')

@section('title', 'Promo & Diskon — Admin NusaBus')
@section('header', 'Manajemen Promo & Potongan Harga')

@section('content')
<div class="flex items-center justify-between mb-4">
    <p class="text-xs text-slate-500">Kelola kode promo untuk diskon/potongan transaksi.</p>
    <a href="{{ route('admin.promos.create') }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">+ Tambah Promo</a>
</div>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <table class="w-full text-xs text-left">
        <thead class="bg-slate-50 text-slate-500 uppercase">
            <tr>
                <th class="py-3 px-4">Kode Promo</th>
                <th class="py-3 px-4">Nama Promo</th>
                <th class="py-3 px-4">Potongan</th>
                <th class="py-3 px-4">Maks Diskon</th>
                <th class="py-3 px-4">Status</th>
                <th class="py-3 px-4 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($promos as $promo)
                <tr>
                    <td class="py-3 px-4 font-mono font-bold text-slate-900">{{ $promo->kode_promo }}</td>
                    <td class="py-3 px-4">{{ $promo->nama_promo }}</td>
                    <td class="py-3 px-4 font-bold text-emerald-700">
                        {{ $promo->tipe === 'percent' ? $promo->nilai . '%' : 'Rp ' . number_format($promo->nilai, 0, ',', '.') }}
                    </td>
                    <td class="py-3 px-4">{{ $promo->maks_diskon ? 'Rp ' . number_format($promo->maks_diskon, 0, ',', '.') : '-' }}</td>
                    <td class="py-3 px-4">{{ $promo->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                    <td class="py-3 px-4 text-right space-x-2">
                        <a href="{{ route('admin.promos.edit', $promo) }}" class="text-sky-700 font-bold hover:underline">Edit</a>
                        <form action="{{ route('admin.promos.destroy', $promo) }}" method="POST" class="inline" onsubmit="return confirm('Hapus promo ini?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-rose-600 font-bold hover:underline">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-8 text-center text-slate-400">Belum ada promo.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $promos->links() }}</div>
@endsection
