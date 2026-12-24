<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Panel — NusaBus')</title>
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
</head>
<body class="bg-slate-100 text-slate-800 font-sans antialiased min-h-screen flex">
    <!-- Sidebar -->
    <aside class="w-64 bg-slate-900 text-slate-300 shrink-0 hidden lg:flex flex-col">
        <div class="h-16 px-5 flex items-center gap-2.5 border-b border-slate-800">
            <div class="w-8 h-8 rounded-lg bg-emerald-600 text-white flex items-center justify-center font-bold">NB</div>
            <div>
                <div class="text-white font-bold text-sm leading-tight">NusaBus Admin</div>
                <div class="text-[11px] text-slate-400">Management Console</div>
            </div>
        </div>

        <nav class="flex-1 p-4 space-y-1 text-sm overflow-y-auto">
            <div class="px-3 pt-1 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-500">Utama</div>
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.dashboard') ? 'bg-emerald-600 text-white font-semibold' : 'hover:bg-slate-800 hover:text-white' }}">
                <span>Dashboard</span>
            </a>

            <div class="px-3 pt-4 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-500">Transaksi &amp; Penumpang</div>
            <a href="{{ route('admin.bookings.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.bookings.index', 'admin.bookings.show') ? 'bg-emerald-600 text-white font-semibold' : 'hover:bg-slate-800 hover:text-white' }}">
                <span>Data Transaksi &amp; Refund</span>
            </a>
            <a href="{{ route('admin.bookings.create') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.bookings.create') ? 'bg-emerald-600 text-white font-semibold' : 'hover:bg-slate-800 hover:text-white' }}">
                <span>+ Pemesanan Loket (POS)</span>
            </a>
            <a href="{{ route('admin.passengers.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.passengers.*') ? 'bg-emerald-600 text-white font-semibold' : 'hover:bg-slate-800 hover:text-white' }}">
                <span>Data Penumpang (Manifest)</span>
            </a>

            <div class="px-3 pt-4 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-500">Perjalanan &amp; Armada</div>
            <a href="{{ route('admin.schedules.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.schedules.*') ? 'bg-emerald-600 text-white font-semibold' : 'hover:bg-slate-800 hover:text-white' }}">
                <span>Jadwal Keberangkatan</span>
            </a>
            <a href="{{ route('admin.routes.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.routes.*') ? 'bg-emerald-600 text-white font-semibold' : 'hover:bg-slate-800 hover:text-white' }}">
                <span>Trayek / Rute</span>
            </a>
            <a href="{{ route('admin.fleets.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.fleets.*') ? 'bg-emerald-600 text-white font-semibold' : 'hover:bg-slate-800 hover:text-white' }}">
                <span>Armada Bus (PO)</span>
            </a>

            <div class="px-3 pt-4 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-500">Agen &amp; Promo</div>
            <a href="{{ route('admin.agents.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.agents.*') ? 'bg-emerald-600 text-white font-semibold' : 'hover:bg-slate-800 hover:text-white' }}">
                <span>Data Agen &amp; Petugas</span>
            </a>
            <a href="{{ route('admin.promos.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.promos.*') ? 'bg-emerald-600 text-white font-semibold' : 'hover:bg-slate-800 hover:text-white' }}">
                <span>Promo &amp; Diskon</span>
            </a>
        </nav>

        <div class="p-4 border-t border-slate-800 space-y-2">
            <a href="{{ route('client.home') }}" class="block w-full text-center px-3 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-white transition">
                &larr; Buka Sisi Client
            </a>
        </div>
    </aside>

    <!-- Main Area -->
    <div class="flex-1 flex flex-col min-w-0">
        <header class="bg-white border-b border-slate-200 h-16 px-4 sm:px-6 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <h1 class="font-bold text-slate-900 text-lg">@yield('header', 'Dashboard Admin')</h1>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('client.home') }}" class="lg:hidden text-xs font-semibold text-emerald-700 bg-emerald-50 px-2.5 py-1.5 rounded-lg">Sisi Client</a>
                <span class="text-xs text-slate-600 hidden sm:inline">Admin: <strong class="text-slate-900">{{ auth()->user()->name }}</strong></span>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-100">Keluar</button>
                </form>
            </div>
        </header>

        <!-- Mobile quick nav -->
        <div class="lg:hidden bg-slate-900 text-slate-200 px-4 py-2 flex gap-2 overflow-x-auto text-xs">
            <a href="{{ route('admin.dashboard') }}" class="px-2.5 py-1 rounded bg-slate-800 whitespace-nowrap">Dashboard</a>
            <a href="{{ route('admin.bookings.index') }}" class="px-2.5 py-1 rounded bg-slate-800 whitespace-nowrap">Transaksi</a>
            <a href="{{ route('admin.bookings.create') }}" class="px-2.5 py-1 rounded bg-slate-800 whitespace-nowrap">+ Loket</a>
            <a href="{{ route('admin.passengers.index') }}" class="px-2.5 py-1 rounded bg-slate-800 whitespace-nowrap">Penumpang</a>
            <a href="{{ route('admin.schedules.index') }}" class="px-2.5 py-1 rounded bg-slate-800 whitespace-nowrap">Jadwal</a>
            <a href="{{ route('admin.routes.index') }}" class="px-2.5 py-1 rounded bg-slate-800 whitespace-nowrap">Trayek</a>
            <a href="{{ route('admin.fleets.index') }}" class="px-2.5 py-1 rounded bg-slate-800 whitespace-nowrap">Armada</a>
            <a href="{{ route('admin.agents.index') }}" class="px-2.5 py-1 rounded bg-slate-800 whitespace-nowrap">Agen</a>
            <a href="{{ route('admin.promos.index') }}" class="px-2.5 py-1 rounded bg-slate-800 whitespace-nowrap">Promo</a>
        </div>

        <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
</body>
</html>
