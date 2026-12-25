```blade
@extends('layouts.client')

@section('title', 'Masuk — NusaBus Ticketing')

@section('content')
<div class="max-w-md mx-auto px-4 py-12">
    @include('partials.flash')

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
        <div class="mb-6">
            <h1 class="text-2xl font-extrabold text-slate-900">Masuk ke NusaBus</h1>
            <p class="text-sm text-slate-500 mt-1">
                Login untuk mengakses riwayat tiket atau mengelola armada &amp; transaksi.
            </p>
        </div>

        <form action="{{ route('login.submit') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none"
                    placeholder="nama@email.com">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi</label>
                <input type="password" name="password" required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none"
                    placeholder="••••••••">
            </div>

            <label class="flex items-center gap-2 text-xs text-slate-600">
                <input type="checkbox" name="remember" class="rounded border-slate-300 text-emerald-600">
                <span>Ingat saya</span>
            </label>

            <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-sm shadow-sm transition">
                Masuk
            </button>
        </form>

        <p class="text-center text-xs text-slate-500 mt-6">
            Belum punya akun?
            <a href="{{ route('register') }}" class="text-emerald-700 font-semibold hover:underline">Daftar sekarang</a>
        </p>
    </div>
</div>
@endsection
```
