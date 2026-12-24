@extends('layouts.admin')

@section('title', 'Trayek / Rute — Admin NusaBus')
@section('header', 'Manajemen Trayek & Titik Naik/Turun')

@section('content')
<div class="flex items-center justify-between mb-4">
    <p class="text-xs text-slate-500">Kelola Kode Trayek (misal BD - JKT), Kota Asal &amp; Tujuan, Durasi, Boarding &amp; Drop-off Points.</p>
    <a href="{{ route('admin.routes.create') }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">+ Tambah Trayek</a>
</div>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 text-slate-500 uppercase">
                <tr>
                    <th class="py-3 px-4">Kode Trayek</th>
                    <th class="py-3 px-4">Rute</th>
                    <th class="py-3 px-4">Durasi</th>
                    <th class="py-3 px-4">Boarding Points</th>
                    <th class="py-3 px-4">Drop-off Points</th>
                    <th class="py-3 px-4 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($routes as $r)
                    <tr>
                        <td class="py-3 px-4"><span class="px-2 py-0.5 rounded bg-slate-900 text-white font-bold">{{ $r->kode_trayek }}</span></td>
                        <td class="py-3 px-4 font-bold text-slate-900">{{ $r->kota_asal }} &rarr; {{ $r->kota_tujuan }}</td>
                        <td class="py-3 px-4">{{ $r->formattedDuration() }}</td>
                        <td class="py-3 px-4 text-slate-600">{{ implode(', ', $r->boarding_points ?? []) }}</td>
                        <td class="py-3 px-4 text-slate-600">{{ implode(', ', $r->drop_off_points ?? []) }}</td>
                        <td class="py-3 px-4 text-right space-x-2">
                            <a href="{{ route('admin.routes.edit', $r) }}" class="text-sky-700 font-bold hover:underline">Edit</a>
                            <form action="{{ route('admin.routes.destroy', $r) }}" method="POST" class="inline" onsubmit="return confirm('Hapus trayek ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-rose-600 font-bold hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center text-slate-400">Belum ada trayek.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $routes->links() }}</div>
@endsection
