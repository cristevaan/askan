<x-layouts.app title="Portal Ticket">
    @php
        $canCreate = $isVerified && ! $isQuotaFull && $hasActiveCategories;
    @endphp

    <div class="space-y-6">
        @if (! $isVerified)
            <div role="alert" class="rounded-xl border border-amber-200 bg-amber-50 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="space-y-1">
                    <h2 class="text-sm font-semibold text-amber-900">Email Anda belum diverifikasi</h2>
                    <p class="text-sm text-amber-800">
                        Verifikasi email diperlukan sebelum Anda dapat membuat Ticket baru. Silakan periksa kotak masuk email Anda atau kirim ulang tautan verifikasi.
                    </p>
                </div>

                <form method="POST" action="{{ route('verification.send') }}" class="shrink-0">
                    @csrf
                    <button type="submit" class="rounded-lg bg-amber-600 px-4 py-2 text-sm font-medium text-white hover:bg-amber-700 cursor-pointer">
                        Kirim Ulang Verifikasi
                    </button>
                </form>
            </div>
        @endif

        <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-5">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Portal Ticket</h1>
                <p class="mt-1 text-sm text-slate-600">
                    Selamat datang, {{ auth()->user()->name }}. Kelola dan pantau seluruh Ticket pribadi Anda.
                </p>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-center sm:text-right">
                    <div class="text-xs font-medium text-slate-500">Kuota Active Ticket</div>
                    <div class="text-lg font-bold tracking-tight {{ $isQuotaFull ? 'text-amber-700' : 'text-slate-900' }}">
                        {{ $activeCount }} / {{ $quota }}
                    </div>
                </div>

                @if ($canCreate)
                    <a href="{{ route('tickets.create') }}" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-700 shadow-xs whitespace-nowrap">
                        Buat Ticket Baru
                    </a>
                @else
                    <a href="{{ route('tickets.create') }}" aria-disabled="true" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-slate-100 px-4 py-2.5 text-sm font-medium text-slate-500 hover:bg-slate-200 whitespace-nowrap">
                        Buat Ticket Terkunci
                    </a>
                @endif
            </div>
        </div>

        @if ($isVerified && $isQuotaFull)
            <div role="status" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                Kuota Active Ticket Anda sudah penuh ({{ $activeCount }} / {{ $quota }}). Ticket berstatus <strong>Open</strong>, <strong>In Progress</strong>, <strong>Waiting for Customer</strong>, dan <strong>Resolved</strong> masih dihitung sebagai Active Ticket sampai berstatus <strong>Closed</strong>.
            </div>
        @elseif ($isVerified && ! $hasActiveCategories)
            <div role="status" class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                Pengajuan Ticket baru sementara tidak tersedia karena belum ada Category aktif. Silakan coba kembali nanti.
            </div>
        @endif

        <section class="rounded-2xl border border-slate-200 bg-white overflow-hidden" aria-label="Daftar Ticket">
            @if ($tickets->isEmpty())
                <div class="p-10 text-center space-y-2">
                    <h2 class="text-base font-semibold text-slate-900">Belum ada Ticket</h2>
                    <p class="text-sm text-slate-600">
                        Anda belum pernah membuat Ticket. Mulai percakapan pribadi dengan Admin dengan membuat Ticket baru.
                    </p>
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
                                <th scope="col" class="px-6 py-3">Diperbarui (WIB)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @foreach ($tickets as $ticket)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-6 py-4 font-mono text-xs font-semibold text-indigo-700 whitespace-nowrap">
                                        <a href="{{ route('tickets.show', $ticket) }}" class="hover:underline">
                                            {{ $ticket->ticket_code }}
                                        </a>
                                    </td>
                                    <td class="px-6 py-4 font-medium text-slate-900">
                                        <div class="flex items-center gap-2">
                                            <a href="{{ route('tickets.show', $ticket) }}" class="hover:text-indigo-700">
                                                {{ $ticket->subject }}
                                            </a>
                                            @if ($ticket->isUnreadForCustomer())
                                                <span class="inline-flex shrink-0 items-center rounded-full bg-indigo-600 px-2 py-0.5 text-[11px] font-semibold text-white">
                                                    Belum Dibaca
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-slate-600 whitespace-nowrap">
                                        {{ $ticket->category->name }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $ticket->status->badgeClasses() }}">
                                            {{ $ticket->status->label() }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-slate-500 whitespace-nowrap">
                                        {{ $ticket->updated_at->format('d M Y, H:i \W\I\B') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <ul class="divide-y divide-slate-200 md:hidden">
                    @foreach ($tickets as $ticket)
                        <li class="p-4">
                            <a href="{{ route('tickets.show', $ticket) }}" class="block space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono text-xs font-semibold text-indigo-700">{{ $ticket->ticket_code }}</span>
                                        @if ($ticket->isUnreadForCustomer())
                                            <span class="inline-flex shrink-0 items-center rounded-full bg-indigo-600 px-2 py-0.5 text-[11px] font-semibold text-white">
                                                Belum Dibaca
                                            </span>
                                        @endif
                                    </div>
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $ticket->status->badgeClasses() }}">
                                        {{ $ticket->status->label() }}
                                    </span>
                                </div>
                                <div class="text-sm font-medium text-slate-900">{{ $ticket->subject }}</div>
                                <div class="flex items-center justify-between gap-2 text-xs text-slate-500">
                                    <span>{{ $ticket->category->name }}</span>
                                    <span>{{ $ticket->updated_at->format('d M Y, H:i \W\I\B') }}</span>
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>

                @if ($tickets->hasPages())
                    <div class="border-t border-slate-200 px-4 py-3 sm:px-6">
                        {{ $tickets->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
</x-layouts.app>
