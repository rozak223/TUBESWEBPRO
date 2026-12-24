@extends('layouts.admin')

@section('title', 'Agen & Petugas — Admin NusaBus')
@section('header', 'Manajemen Data Agen & Petugas')

@section('content')
<div class="flex items-center justify-between mb-4">
    <p class="text-xs text-slate-500">Kelola Kode Agen, Nama Petugas, Wilayah Agen, dan Persentase Komisi (opsional).</p>
    <a href="{{ route('admin.agents.create') }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">+ Tambah Agen</a>
</div>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 text-slate-500 uppercase">
                <tr>
                    <th class="py-3 px-4">Kode Agen</th>
                    <th class="py-3 px-4">Nama Petugas</th>
                    <th class="py-3 px-4">Wilayah Agen</th>
                    <th class="py-3 px-4">Komisi (%)</th>
                    <th class="py-3 px-4">Transaksi Lunas</th>
                    <th class="py-3 px-4">Total Komisi</th>
                    <th class="py-3 px-4 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($agents as $ag)
                    <tr>
                        <td class="py-3 px-4 font-mono font-bold text-slate-900">{{ $ag->kode_agen }}</td>
                        <td class="py-3 px-4 font-semibold">{{ $ag->nama_petugas }}</td>
                        <td class="py-3 px-4">{{ $ag->wilayah_agen }}</td>
                        <td class="py-3 px-4">{{ $ag->persentase_komisi !== null ? $ag->persentase_komisi . '%' : 'Tidak diset (Opsional)' }}</td>
                        <td class="py-3 px-4">{{ $ag->bookings_count }} trx (Rp {{ number_format($ag->bookings_sum_total_setelah_diskon ?? 0, 0, ',', '.') }})</td>
                        <td class="py-3 px-4 font-bold text-emerald-700">Rp {{ number_format($ag->bookings_sum_komisi_agen_nominal ?? 0, 0, ',', '.') }}</td>
                        <td class="py-3 px-4 text-right space-x-2">
                            <a href="{{ route('admin.agents.edit', $ag) }}" class="text-sky-700 font-bold hover:underline">Edit</a>
                            <form action="{{ route('admin.agents.destroy', $ag) }}" method="POST" class="inline" onsubmit="return confirm('Hapus agen ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-rose-600 font-bold hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-8 text-center text-slate-400">Belum ada data agen.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $agents->links() }}</div>
@endsection
