<x-layouts.app title="Direktori Customer">
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Direktori Customer</h1>
            <p class="mt-1 text-sm text-slate-600">
                Pantau akun Customer, status verifikasi email, pemakaian kuota Active Ticket, dan moderasi penangguhan akun.
            </p>
        </div>

        <section class="rounded-2xl border border-slate-200 bg-white overflow-hidden" aria-label="Daftar Customer">
            <form method="GET" action="{{ route('admin.customers.index') }}" class="border-b border-slate-200 bg-slate-50/70 p-4 sm:px-6">
                <div class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-end">
                    <div class="flex-1">
                        <label for="customer-q" class="block text-xs font-medium text-slate-600">Cari Customer</label>
                        <input
                            id="customer-q"
                            type="search"
                            name="q"
                            value="{{ $search }}"
                            placeholder="Nama atau alamat email Customer..."
                            class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                        >
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="submit" class="inline-flex flex-1 sm:flex-none items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 cursor-pointer">
                            Cari
                        </button>
                        @if ($search !== '')
                            <a href="{{ route('admin.customers.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                                Reset
                            </a>
                        @endif
                    </div>
                </div>
            </form>

            @if ($customers->isEmpty())
                <div class="p-10 text-center space-y-2">
                    <h2 class="text-base font-semibold text-slate-900">Tidak ada Customer ditemukan</h2>
                    <p class="text-sm text-slate-600">
                        {{ $search !== '' ? 'Coba kata kunci pencarian lain.' : 'Belum ada akun Customer yang terdaftar.' }}
                    </p>
                </div>
            @else
                <div class="hidden md:block overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-6 py-3">Customer</th>
                                <th scope="col" class="px-6 py-3">Verifikasi Email</th>
                                <th scope="col" class="px-6 py-3">Kuota Active Ticket</th>
                                <th scope="col" class="px-6 py-3">Status Akun</th>
                                <th scope="col" class="px-6 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @foreach ($customers as $customer)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-6 py-4">
                                        <div class="font-medium text-slate-900">{{ $customer->name }}</div>
                                        <div class="text-xs text-slate-500">{{ $customer->email }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        @if ($customer->hasVerifiedEmail())
                                            <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20">Terverifikasi</span>
                                        @else
                                            <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-600/20">Belum terverifikasi</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap font-medium text-slate-900">
                                        {{ $customer->active_tickets_count }} / {{ $customer->active_ticket_quota }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        @if ($customer->is_suspended)
                                            <span class="inline-flex items-center rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-medium text-rose-700 ring-1 ring-inset ring-rose-600/20">Suspended</span>
                                        @else
                                            <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700 ring-1 ring-inset ring-slate-500/20">Aktif</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right">
                                        <a href="{{ route('admin.customers.show', $customer) }}" class="text-sm font-medium text-indigo-700 hover:text-indigo-900 hover:underline">
                                            Lihat Riwayat
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <ul class="divide-y divide-slate-200 md:hidden">
                    @foreach ($customers as $customer)
                        <li class="p-4 space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <div class="text-sm font-medium text-slate-900">{{ $customer->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $customer->email }}</div>
                                </div>
                                @if ($customer->is_suspended)
                                    <span class="inline-flex items-center rounded-full bg-rose-50 px-2 py-0.5 text-xs font-medium text-rose-700 ring-1 ring-inset ring-rose-600/20">Suspended</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700 ring-1 ring-inset ring-slate-500/20">Aktif</span>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600">
                                <span>
                                    {{ $customer->hasVerifiedEmail() ? 'Terverifikasi' : 'Belum terverifikasi' }}
                                    &middot; Active Ticket: <strong>{{ $customer->active_tickets_count }} / {{ $customer->active_ticket_quota }}</strong>
                                </span>
                                <a href="{{ route('admin.customers.show', $customer) }}" class="font-medium text-indigo-700 hover:underline">
                                    Lihat Riwayat
                                </a>
                            </div>
                        </li>
                    @endforeach
                </ul>

                @if ($customers->hasPages())
                    <div class="border-t border-slate-200 px-4 py-3 sm:px-6">
                        {{ $customers->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
</x-layouts.app>
