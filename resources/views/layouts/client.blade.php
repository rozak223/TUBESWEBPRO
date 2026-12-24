<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'NusaBus — Pemesanan Tiket Bus Antar Kota')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <style>
        @media print {
            body { background: #fff !important; }
            .print\:hidden { display: none !important; }
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 font-sans antialiased min-h-screen flex flex-col">
    <header class="bg-white/95 backdrop-blur border-b border-slate-200 sticky top-0 z-40 print:hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('client.home') }}" class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-emerald-600 to-teal-700 text-white flex items-center justify-center shadow-sm">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h8m-8 4h8m-6 4h4M6 3h12a2 2 0 012 2v11a2 2 0 01-2 2h-1l1 2h-2l-1-2H9l-1 2H6l1-2H6a2 2 0 01-2-2V5a2 2 0 012-2z"/>
                    </svg>
                </div>
                <div>
                    <div class="font-extrabold text-slate-900 leading-none tracking-tight">NusaBus</div>
                    <div class="text-[11px] font-medium text-emerald-700">E-Ticketing Bus AKAP</div>
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-6 text-sm font-semibold">
                <a href="{{ route('client.home') }}" class="{{ request()->routeIs('client.home') ? 'text-emerald-700' : 'text-slate-600 hover:text-slate-900' }}">Beranda</a>
                <a href="{{ route('client.schedules') }}" class="{{ request()->routeIs('client.schedules') ? 'text-emerald-700' : 'text-slate-600 hover:text-slate-900' }}">Jadwal & Rute</a>
                <a href="{{ route('client.bookings.lookup') }}" class="{{ request()->routeIs('client.bookings.lookup') ? 'text-emerald-700' : 'text-slate-600 hover:text-slate-900' }}">Cek Kode Booking</a>
                @auth
                    <a href="{{ route('client.my-bookings') }}" class="{{ request()->routeIs('client.my-bookings') ? 'text-emerald-700' : 'text-slate-600 hover:text-slate-900' }}">Tiket Saya</a>
                @endauth
            </nav>

            <div class="flex items-center gap-2.5">
                @auth
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800 transition">
                            <span>Panel Admin</span>
                        </a>
                    @endif
                    <div class="hidden sm:flex items-center gap-2 text-xs text-slate-600 bg-slate-100 px-3 py-1.5 rounded-lg">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span class="font-semibold text-slate-800">{{ auth()->user()->name }}</span>
                    </div>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-100 transition">
                            Keluar
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="px-3.5 py-1.5 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-100 transition">Masuk</a>
                    <a href="{{ route('register') }}" class="px-3.5 py-1.5 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 shadow-sm transition">Daftar</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="flex-1">
        @yield('content')
    </main>

    <footer class="bg-slate-900 text-slate-400 mt-16 print:hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 grid grid-cols-1 md:grid-cols-3 gap-8 text-sm">
            <div>
                <div class="text-white font-bold text-base mb-2">NusaBus Ticketing</div>
                <p class="leading-relaxed text-slate-400">Platform pemesanan tiket bus antar kota dengan pemilihan kursi interaktif, dukungan agen resmi, serta kebijakan refund & reschedule transparan.</p>
            </div>
            <div>
                <div class="text-white font-semibold mb-2">Ketentuan Refund & Reschedule</div>
                <ul class="space-y-1 text-xs leading-relaxed">
                    <li>• Refund H-3 (&ge; 72 jam sebelum berangkat): <span class="text-emerald-400 font-semibold">100%</span></li>
                    <li>• Refund H-2 s.d. H-1 (24–72 jam): <span class="text-amber-400 font-semibold">50%</span></li>
                    <li>• Refund &lt; H-1 (&lt; 24 jam): <span class="text-rose-400 font-semibold">Hangus (0%)</span></li>
                    <li>• Reschedule: Maksimal <span class="text-white font-semibold">H+3 dari jadwal awal</span> &amp; menyesuaikan selisih tarif.</li>
                </ul>
            </div>
            <div>
                <div class="text-white font-semibold mb-2">Navigasi Cepat</div>
                <div class="flex flex-col space-y-1.5 text-xs">
                    <a href="{{ route('client.schedules') }}" class="hover:text-white">Cari Jadwal Bus</a>
                    <a href="{{ route('client.bookings.lookup') }}" class="hover:text-white">Cek Status &amp; E-Tiket</a>
                    <a href="{{ route('login') }}" class="hover:text-white">Login Client / Admin</a>
                </div>
            </div>
        </div>
        <div class="border-t border-slate-800 py-4 text-center text-xs text-slate-500">
            &copy; {{ date('Y') }} NusaBus Ticketing System. Side Client &amp; Side Admin.
        </div>
    </footer>
</body>
</html>
