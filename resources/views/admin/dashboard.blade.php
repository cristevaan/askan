<x-layouts.app title="Dashboard Admin">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Dashboard Admin</h1>
                <p class="mt-2 text-sm text-slate-600">
                    Selamat datang, {{ auth()->user()->name }}. Antrean Ticket dan panel triase Admin akan tampil di halaman ini.
                </p>
            </div>
            <span class="inline-flex items-center rounded-full bg-indigo-50 px-3 py-1 text-xs font-medium text-indigo-700 ring-1 ring-inset ring-indigo-600/20">
                Admin
            </span>
        </div>
    </div>
</x-layouts.app>
