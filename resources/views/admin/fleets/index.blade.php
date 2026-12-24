@extends('layouts.admin')

@section('title', 'Data Armada Bus — Admin NusaBus')
@section('header', 'Manajemen Armada Bus (PO)')

@section('content')
<div class="flex items-center justify-between mb-4">
    <p class="text-xs text-slate-500">Kelola Nama PO, No. Lambung, Nomor Polisi, Kelas Layanan, dan Kapasitas Kursi.</p>
    <a href="{{ route('admin.fleets.create') }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">+ Tambah Armada</a>
</div>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 text-slate-500 uppercase">
                <tr>
                    <th class="py-3 px-4">Nama PO</th>
                    <th class="py-3 px-4">No. Lambung</th>
                    <th class="py-3 px-4">Nomor Polisi</th>
                    <th class="py-3 px-4">Kelas Layanan</th>
                    <th class="py-3 px-4">Kapasitas</th>
                    <th class="py-3 px-4">Status</th>
                    <th class="py-3 px-4 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($fleets as $fleet)
                    <tr>
                        <td class="py-3 px-4 font-bold text-slate-900">{{ $fleet->nama_po }}</td>
                        <td class="py-3 px-4 font-mono">{{ $fleet->no_lambung }}</td>
                        <td class="py-3 px-4 font-mono">{{ $fleet->nomor_polisi }}</td>
                        <td class="py-3 px-4"><span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 font-semibold">{{ $fleet->kelas_layanan }}</span></td>
                        <td class="py-3 px-4">{{ $fleet->kapasitas_kursi }} kursi ({{ $fleet->layout_kursi }})</td>
                        <td class="py-3 px-4">
                            <span class="px-2 py-0.5 rounded {{ $fleet->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }} font-semibold">
                                {{ $fleet->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="py-3 px-4 text-right space-x-2">
                            <a href="{{ route('admin.fleets.edit', $fleet) }}" class="text-sky-700 font-bold hover:underline">Edit</a>
                            <form action="{{ route('admin.fleets.destroy', $fleet) }}" method="POST" class="inline" onsubmit="return confirm('Hapus armada ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-rose-600 font-bold hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-8 text-center text-slate-400">Belum ada data armada.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $fleets->links() }}</div>
@endsection
