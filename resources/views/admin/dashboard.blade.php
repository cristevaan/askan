<x-layouts.app title="Dashboard Admin">
    @php
        $metricCards = [
            [
                'label' => 'Open',
                'description' => 'Ticket baru menunggu penanganan',
                'value' => $metrics['open'],
                'accent' => 'text-sky-700',
            ],
            [
                'label' => 'In Progress',
                'description' => 'Sedang ditangani oleh Admin',
                'value' => $metrics['in_progress'],
                'accent' => 'text-indigo-700',
            ],
            [
                'label' => 'Waiting for Customer',
                'description' => 'Menunggu balasan dari Customer',
                'value' => $metrics['waiting_for_customer'],
                'accent' => 'text-amber-700',
            ],
            [
                'label' => 'Needs Response',
                'description' => 'Open/In Progress dengan balasan terakhir Customer',
                'value' => $metrics['needs_response'],
                'accent' => 'text-rose-700',
            ],
        ];
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Dashboard Admin</h1>
                <p class="mt-1 text-sm text-slate-600">
                    Antrean prioritas FIFO dan triase seluruh Ticket pribadi.
                </p>
            </div>
            <span class="inline-flex w-fit items-center rounded-full bg-indigo-50 px-3 py-1 text-xs font-medium text-indigo-700 ring-1 ring-inset ring-indigo-600/20">
                Admin
            </span>
        </div>

        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4" aria-label="Ringkasan metrik Ticket">
            @foreach ($metricCards as $card)
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $card['label'] }}</div>
                    <div class="mt-2 text-3xl font-bold tracking-tight {{ $card['accent'] }}">{{ $card['value'] }}</div>
                    <p class="mt-1 text-xs text-slate-500">{{ $card['description'] }}</p>
                </div>
            @endforeach
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white overflow-hidden" aria-label="Antrean Ticket Admin">
            {{-- Tab navigasi antrean (Active / Closed / Spam) --}}
            <div class="border-b border-slate-200 px-4 sm:px-6">
                <nav class="-mb-px flex gap-6" aria-label="Tab antrean Ticket">
                    <a
                        href="{{ route('admin.dashboard') }}"
                        class="whitespace-nowrap border-b-2 py-3.5 text-sm font-medium {{ $tab === 'active' ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-700' }}"
                    >
                        Active Tickets
                    </a>
                    <a
                        href="{{ route('admin.dashboard', ['tab' => 'closed']) }}"
                        class="whitespace-nowrap border-b-2 py-3.5 text-sm font-medium {{ $tab === 'closed' ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-700' }}"
                    >
                        Closed
                    </a>
                    <a
                        href="{{ route('admin.dashboard', ['tab' => 'spam']) }}"
                        class="whitespace-nowrap border-b-2 py-3.5 text-sm font-medium {{ $tab === 'spam' ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-700' }}"
                    >
                        Spam
                    </a>
                </nav>
            </div>

            <form method="GET" action="{{ route('admin.dashboard') }}" class="border-b border-slate-200 bg-slate-50/70 p-4 sm:px-6">
                @if ($tab !== 'active')
                    <input type="hidden" name="tab" value="{{ $tab }}">
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                    <div class="{{ $tab === 'active' ? 'lg:col-span-4' : 'lg:col-span-6' }}">
                        <label for="filter-q" class="block text-xs font-medium text-slate-600">Cari Ticket</label>
                        <input
                            id="filter-q"
                            type="search"
                            name="q"
                            value="{{ $filters['q'] }}"
                            placeholder="Kode, subjek, nama, atau email..."
                            class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                        >
                    </div>

                    @if ($tab === 'active')
                        <div class="lg:col-span-2">
                            <label for="filter-status" class="block text-xs font-medium text-slate-600">Status</label>
                            <select
                                id="filter-status"
                                name="status"
                                class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                            >
                                <option value="">Semua Status</option>
                                @foreach (\App\Enums\TicketStatus::cases() as $statusCase)
                                    @if ($statusCase->isActive())
                                        <option value="{{ $statusCase->value }}" @selected($filters['status'] === $statusCase->value)>
                                            {{ $statusCase->label() }}
                                        </option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="lg:col-span-2">
                        <label for="filter-category" class="block text-xs font-medium text-slate-600">Category</label>
                        <select
                            id="filter-category"
                            name="category_id"
                            class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                        >
                            <option value="">Semua Category</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected($filters['category_id'] === $category->id)>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:col-span-2">
                        <label for="filter-priority" class="block text-xs font-medium text-slate-600">Internal Priority</label>
                        <select
                            id="filter-priority"
                            name="internal_priority"
                            class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                        >
                            <option value="">Semua Internal Priority</option>
                            @foreach (\App\Enums\InternalPriority::cases() as $priorityCase)
                                <option value="{{ $priorityCase->value }}" @selected($filters['internal_priority'] === $priorityCase->value)>
                                    {{ $priorityCase->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:col-span-2 flex items-center gap-2">
                        <button type="submit" class="inline-flex flex-1 items-center justify-center rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-medium text-white hover:bg-indigo-700 cursor-pointer">
                            Filter
                        </button>
                        @if ($filters['q'] !== '' || $filters['status'] !== '' || $filters['category_id'] !== null || $filters['internal_priority'] !== '')
                            <a
                                href="{{ route('admin.dashboard', $tab !== 'active' ? ['tab' => $tab] : []) }}"
                                class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                            >
                                Reset
                            </a>
                        @endif
                    </div>
                </div>
            </form>

            @if ($tickets->isEmpty())
                <div class="p-10 text-center space-y-2">
                    <h2 class="text-base font-semibold text-slate-900">Tidak ada Ticket ditemukan</h2>
                    <p class="text-sm text-slate-600">
                        @if ($tab === 'spam')
                            Belum ada Ticket yang diarsipkan sebagai spam.
                        @elseif ($tab === 'closed')
                            Belum ada Ticket berstatus Closed.
                        @else
                            Belum ada Active Ticket dalam antrean saat ini.
                        @endif
                    </p>
                </div>
            @else
                <div class="hidden md:block overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-6 py-3">Kode</th>
                                <th scope="col" class="px-6 py-3">Subjek &amp; Customer</th>
                                <th scope="col" class="px-6 py-3">Category</th>
                                <th scope="col" class="px-6 py-3">Internal Priority</th>
                                <th scope="col" class="px-6 py-3">Status</th>
                                <th scope="col" class="px-6 py-3">
                                    @if ($tab === 'spam')
                                        Diarsipkan (WIB)
                                    @elseif ($tab === 'closed')
                                        Ditutup (WIB)
                                    @else
                                        Message Terakhir (WIB)
                                    @endif
                                </th>
                                @if ($tab === 'spam')
                                    <th scope="col" class="px-6 py-3 text-right">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @foreach ($tickets as $ticket)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-6 py-4 font-mono text-xs font-semibold text-indigo-700 whitespace-nowrap">
                                        <a href="{{ route('admin.tickets.show', $ticket) }}" class="hover:underline">
                                            {{ $ticket->ticket_code }}
                                        </a>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-2">
                                            <a href="{{ route('admin.tickets.show', $ticket) }}" class="font-medium text-slate-900 hover:text-indigo-700">
                                                {{ $ticket->subject }}
                                            </a>
                                            @if ($ticket->isUnreadForAdmin())
                                                <span class="inline-flex shrink-0 items-center rounded-full bg-indigo-600 px-2 py-0.5 text-[11px] font-semibold text-white">
                                                    Belum Dibaca
                                                </span>
                                            @endif
                                        </div>
                                        <div class="mt-0.5 text-xs text-slate-500">
                                            {{ $ticket->user->name }}
                                            @if ($ticket->user->is_suspended)
                                                <span class="ml-1 inline-flex items-center rounded-full bg-rose-50 px-2 py-0.5 text-[11px] font-medium text-rose-700 ring-1 ring-inset ring-rose-600/20">Suspended</span>
                                            @endif
                                            &middot; {{ $ticket->user->email }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-slate-600 whitespace-nowrap">
                                        {{ $ticket->category->name }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $ticket->internal_priority->badgeClasses() }}">
                                            {{ $ticket->internal_priority->label() }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $ticket->status->badgeClasses() }}">
                                            {{ $ticket->status->label() }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-slate-500 whitespace-nowrap">
                                        @php
                                            $displayTime = match ($tab) {
                                                'spam' => $ticket->deleted_at,
                                                'closed' => $ticket->closed_at,
                                                default => $ticket->last_message_at,
                                            };
                                        @endphp
                                        {{ $displayTime?->format('d M Y, H:i \W\I\B') ?? '—' }}
                                    </td>
                                    @if ($tab === 'spam')
                                        <td class="px-6 py-4 text-right whitespace-nowrap">
                                            <form method="POST" action="{{ route('admin.tickets.restore', $ticket) }}">
                                                @csrf
                                                <button type="submit" class="inline-flex items-center rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800 hover:bg-emerald-100 cursor-pointer">
                                                    Restore
                                                </button>
                                            </form>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <ul class="divide-y divide-slate-200 md:hidden">
                    @foreach ($tickets as $ticket)
                        <li class="p-4 space-y-3">
                            <a href="{{ route('admin.tickets.show', $ticket) }}" class="block space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono text-xs font-semibold text-indigo-700">{{ $ticket->ticket_code }}</span>
                                        @if ($ticket->isUnreadForAdmin())
                                            <span class="inline-flex shrink-0 items-center rounded-full bg-indigo-600 px-2 py-0.5 text-[11px] font-semibold text-white">
                                                Belum Dibaca
                                            </span>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $ticket->internal_priority->badgeClasses() }}">
                                            {{ $ticket->internal_priority->label() }}
                                        </span>
                                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $ticket->status->badgeClasses() }}">
                                            {{ $ticket->status->label() }}
                                        </span>
                                    </div>
                                </div>
                                <div class="text-sm font-medium text-slate-900">{{ $ticket->subject }}</div>
                                <div class="text-xs text-slate-500">
                                    {{ $ticket->user->name }}
                                    @if ($ticket->user->is_suspended)
                                        <span class="ml-1 inline-flex items-center rounded-full bg-rose-50 px-2 py-0.5 text-[11px] font-medium text-rose-700 ring-1 ring-inset ring-rose-600/20">Suspended</span>
                                    @endif
                                    &middot; {{ $ticket->user->email }}
                                </div>
                                <div class="flex items-center justify-between gap-2 text-xs text-slate-500">
                                    <span>{{ $ticket->category->name }}</span>
                                    @php
                                        $displayTime = match ($tab) {
                                            'spam' => $ticket->deleted_at,
                                            'closed' => $ticket->closed_at,
                                            default => $ticket->last_message_at,
                                        };
                                    @endphp
                                    <span>{{ $displayTime?->format('d M Y, H:i \W\I\B') ?? '—' }}</span>
                                </div>
                            </a>
                            @if ($tab === 'spam')
                                <form method="POST" action="{{ route('admin.tickets.restore', $ticket) }}">
                                    @csrf
                                    <button type="submit" class="w-full inline-flex items-center justify-center rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800 hover:bg-emerald-100 cursor-pointer">
                                        Restore
                                    </button>
                                </form>
                            @endif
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
