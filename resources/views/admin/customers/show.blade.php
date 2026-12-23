<x-layouts.app :title="$customer->name . ' — Detail Customer'">
    <div class="space-y-6">
        <div class="flex items-center justify-between gap-3">
            <a href="{{ route('admin.customers.index') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">
                &larr; Kembali ke Direktori Customer
            </a>
        </div>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $customer->name }}</h1>
                        @if ($customer->is_suspended)
                            <span class="inline-flex items-center rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-medium text-rose-700 ring-1 ring-inset ring-rose-600/20">Suspended</span>
                        @else
                            <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20">Aktif</span>
                        @endif
                    </div>
                    <p class="text-sm text-slate-600">{{ $customer->email }}</p>
                </div>

                <div>
                    @if ($customer->is_suspended)
                        <form
                            method="POST"
                            action="{{ route('admin.customers.unsuspend', $customer) }}"
                            onsubmit="return confirm('Cabut penangguhan akun Customer {{ $customer->name }}? Customer akan dapat masuk dan membuat Ticket kembali.');"
                        >
                            @csrf
                            <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 shadow-xs cursor-pointer">
                                Pulihkan Akun (Unsuspend)
                            </button>
                        </form>
                    @else
                        <form
                            method="POST"
                            action="{{ route('admin.customers.suspend', $customer) }}"
                            onsubmit="return confirm('Tangguhkan akun Customer {{ $customer->name }}? Sesi aktif akan segera dicabut, tetapi riwayat Ticket tetap dipertahankan.');"
                        >
                            @csrf
                            <button type="submit" class="inline-flex items-center justify-center rounded-lg border border-rose-300 bg-rose-50 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">
                                Tangguhkan Akun (Suspend)
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 border-t border-slate-200 pt-4 text-sm">
                <div>
                    <dt class="text-xs font-medium text-slate-500">Verifikasi Email</dt>
                    <dd class="mt-1 font-medium text-slate-900">
                        {{ $customer->hasVerifiedEmail() ? 'Terverifikasi' : 'Belum terverifikasi' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Kuota Active Ticket</dt>
                    <dd class="mt-1 font-medium text-slate-900">{{ $activeCount }} / {{ $customer->active_ticket_quota }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Terdaftar (WIB)</dt>
                    <dd class="mt-1 font-medium text-slate-900">{{ $customer->created_at->format('d M Y, H:i \W\I\B') }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Status Penangguhan</dt>
                    <dd class="mt-1 font-medium text-slate-900">
                        @if ($customer->is_suspended)
                            Suspended @if ($customer->suspended_at)<span class="block text-xs font-normal text-slate-500">{{ $customer->suspended_at->format('d M Y, H:i \W\I\B') }}</span>@endif
                        @else
                            Tidak ditangguhkan
                        @endif
                    </dd>
                </div>
            </dl>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white overflow-hidden" aria-label="Riwayat lengkap Ticket Customer">
            <div class="border-b border-slate-200 px-6 py-4">
                <h2 class="text-base font-semibold text-slate-900">Riwayat Lengkap Ticket ({{ $tickets->count() }})</h2>
                <p class="mt-0.5 text-xs text-slate-500">Mencakup seluruh Ticket aktif, Closed, dan yang diarsipkan sebagai Spam.</p>
            </div>

            @if ($tickets->isEmpty())
                <div class="p-10 text-center space-y-1">
                    <h3 class="text-sm font-semibold text-slate-900">Belum ada Ticket</h3>
                    <p class="text-sm text-slate-600">Customer ini belum pernah membuat Ticket.</p>
                </div>
            @else
                <div class="hidden md:block overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-6 py-3">Kode</th>
                                <th scope="col" class="px-6 py-3">Subjek</th>
                                <th scope="col" class="px-6 py-3">Category</th>
                                <th scope="col" class="px-6 py-3">Status</th>
                                <th scope="col" class="px-6 py-3">Dibuat (WIB)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @foreach ($tickets as $ticket)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-6 py-4 font-mono text-xs font-semibold whitespace-nowrap">
                                        @if ($ticket->trashed())
                                            <span class="text-slate-500">{{ $ticket->ticket_code }}</span>
                                        @else
                                            <a href="{{ route('admin.tickets.show', $ticket) }}" class="text-indigo-700 hover:underline">
                                                {{ $ticket->ticket_code }}
                                            </a>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4">
                                        @if ($ticket->trashed())
                                            <span class="font-medium text-slate-600">{{ $ticket->subject }}</span>
                                        @else
                                            <a href="{{ route('admin.tickets.show', $ticket) }}" class="font-medium text-slate-900 hover:text-indigo-700">
                                                {{ $ticket->subject }}
                                            </a>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-slate-600 whitespace-nowrap">{{ $ticket->category->name }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center gap-1.5">
                                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $ticket->status->badgeClasses() }}">
                                                {{ $ticket->status->label() }}
                                            </span>
                                            @if ($ticket->trashed())
                                                <span class="inline-flex items-center rounded-full bg-rose-50 px-2 py-0.5 text-xs font-medium text-rose-700 ring-1 ring-inset ring-rose-600/20">Spam</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-slate-500 whitespace-nowrap">
                                        {{ $ticket->created_at->format('d M Y, H:i \W\I\B') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <ul class="divide-y divide-slate-200 md:hidden">
                    @foreach ($tickets as $ticket)
                        <li class="p-4 space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-xs font-semibold {{ $ticket->trashed() ? 'text-slate-500' : 'text-indigo-700' }}">
                                    @if ($ticket->trashed())
                                        {{ $ticket->ticket_code }}
                                    @else
                                        <a href="{{ route('admin.tickets.show', $ticket) }}" class="hover:underline">{{ $ticket->ticket_code }}</a>
                                    @endif
                                </span>
                                <div class="flex items-center gap-1.5">
                                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $ticket->status->badgeClasses() }}">
                                        {{ $ticket->status->label() }}
                                    </span>
                                    @if ($ticket->trashed())
                                        <span class="inline-flex items-center rounded-full bg-rose-50 px-2 py-0.5 text-xs font-medium text-rose-700 ring-1 ring-inset ring-rose-600/20">Spam</span>
                                    @endif
                                </div>
                            </div>
                            <div class="text-sm font-medium {{ $ticket->trashed() ? 'text-slate-600' : 'text-slate-900' }}">{{ $ticket->subject }}</div>
                            <div class="flex items-center justify-between text-xs text-slate-500">
                                <span>{{ $ticket->category->name }}</span>
                                <span>{{ $ticket->created_at->format('d M Y, H:i \W\I\B') }}</span>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-layouts.app>
