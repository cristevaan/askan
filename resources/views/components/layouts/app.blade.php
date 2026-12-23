@props([
    'title' => 'Askan',
    'fullHeight' => false,
])

<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title === 'Askan' ? 'Askan — Layanan Tiket Pribadi' : $title . ' — Askan' }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full font-sans text-slate-900 antialiased flex flex-col">
    @auth
        <header x-data="{ menuOpen: false }" class="bg-white border-b border-slate-200 sticky top-0 z-30">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex h-16 items-center justify-between gap-4">
                    <div class="flex items-center gap-6">
                        <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('tickets.index') }}" class="flex items-center gap-2 font-semibold text-lg tracking-tight text-slate-900">
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-white text-sm font-bold">A</span>
                            <span>Askan</span>
                        </a>

                        <nav class="hidden md:flex items-center gap-1" aria-label="Navigasi utama">
                            @if (auth()->user()->isAdmin())
                                <a href="{{ route('admin.dashboard') }}" class="rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.dashboard', 'admin.tickets.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                    Dashboard
                                </a>
                                <a href="{{ route('admin.categories.index') }}" class="rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.categories.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                    Kategori
                                </a>
                                <a href="{{ route('admin.customers.index') }}" class="rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.customers.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                    Customer
                                </a>
                            @else
                                <a href="{{ route('tickets.index') }}" class="rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('tickets.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                    Portal Ticket
                                </a>
                            @endif

                            <a href="{{ route('profile.edit') }}" class="rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('profile.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                Profil
                            </a>
                        </nav>
                    </div>

                    <div class="hidden md:flex items-center gap-3">
                        <span class="text-sm text-slate-600">
                            {{ auth()->user()->name }}
                            @if (auth()->user()->isAdmin())
                                <span class="ml-1 inline-flex items-center rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700 ring-1 ring-inset ring-indigo-600/20">Admin</span>
                            @endif
                        </span>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
                                Keluar
                            </button>
                        </form>
                    </div>

                    <button
                        type="button"
                        @click="menuOpen = !menuOpen"
                        :aria-expanded="menuOpen.toString()"
                        aria-controls="mobile-nav"
                        class="md:hidden inline-flex items-center justify-center rounded-lg p-2 text-slate-600 hover:bg-slate-100 hover:text-slate-900"
                    >
                        <span class="sr-only">Buka menu navigasi</span>
                        <svg x-show="!menuOpen" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                        <svg x-show="menuOpen" x-cloak class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <div id="mobile-nav" x-show="menuOpen" x-cloak class="md:hidden border-t border-slate-200 bg-white px-4 py-3 space-y-1">
                <div class="px-3 py-2 text-xs font-medium text-slate-500">
                    {{ auth()->user()->name }} ({{ auth()->user()->email }})
                </div>
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="block rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.dashboard', 'admin.tickets.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-100' }}">
                        Dashboard
                    </a>
                    <a href="{{ route('admin.categories.index') }}" class="block rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.categories.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-100' }}">
                        Kategori
                    </a>
                    <a href="{{ route('admin.customers.index') }}" class="block rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.customers.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-100' }}">
                        Customer
                    </a>
                @else
                    <a href="{{ route('tickets.index') }}" class="block rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('tickets.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-100' }}">
                        Portal Ticket
                    </a>
                @endif
                <a href="{{ route('profile.edit') }}" class="block rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('profile.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-100' }}">
                    Profil
                </a>
                <form method="POST" action="{{ route('logout') }}" class="pt-1">
                    @csrf
                    <button type="submit" class="w-full text-left rounded-lg px-3 py-2 text-sm font-medium text-rose-700 hover:bg-rose-50 cursor-pointer">
                        Keluar
                    </button>
                </form>
            </div>
        </header>
    @else
        <header class="bg-white/90 backdrop-blur border-b border-slate-200">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
                <a href="{{ route('home') }}" class="flex items-center gap-2 font-semibold text-lg tracking-tight text-slate-900">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-white text-sm font-bold">A</span>
                    <span>Askan</span>
                </a>

                <nav class="flex items-center gap-3" aria-label="Autentikasi">
                    <a href="{{ route('login') }}" class="rounded-lg px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}" class="rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-medium text-white hover:bg-indigo-700 shadow-xs">
                        Daftar
                    </a>
                </nav>
            </div>
        </header>
    @endauth

    <main class="flex-1 {{ $fullHeight ? 'flex items-center justify-center' : 'py-8' }}">
        <div class="w-full {{ $fullHeight ? 'max-w-5xl' : 'max-w-6xl' }} mx-auto px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <div role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div role="alert" class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    {{ session('error') }}
                </div>
            @endif

            {{ $slot }}
        </div>
    </main>

    <footer class="border-t border-slate-200 bg-white">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500">
            <span>&copy; {{ date('Y') }} Askan &mdash; Sistem Ticketing Pribadi</span>
            <span>Zona waktu: WIB (Asia/Jakarta)</span>
        </div>
    </footer>
</body>
</html>
