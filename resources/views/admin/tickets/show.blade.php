<x-layouts.app :title="$ticket->ticket_code . ' — ' . $ticket->subject">
    @php
        $closedByLabel = match ($ticket->closed_by_type) {
            \App\Enums\ClosedByType::Customer => 'Ditutup oleh Customer',
            \App\Enums\ClosedByType::Admin => 'Ditutup oleh Admin',
            \App\Enums\ClosedByType::System => 'Ditutup otomatis oleh Sistem',
            default => 'Ditutup',
        };
    @endphp

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('admin.dashboard') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">
                &larr; Kembali ke Dashboard Admin
            </a>

            <span class="font-mono text-xs font-semibold text-slate-500">{{ $ticket->ticket_code }}</span>
        </div>

        @error('status')
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                {{ $message }}
            </div>
        @enderror

        <section class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-mono text-xs font-semibold text-indigo-700">{{ $ticket->ticket_code }}</span>
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $ticket->status->badgeClasses() }}">
                            {{ $ticket->status->label() }}
                        </span>
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $ticket->internal_priority->badgeClasses() }}">
                            Priority: {{ $ticket->internal_priority->label() }}
                        </span>
                    </div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $ticket->subject }}</h1>
                </div>
            </div>

            <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 border-t border-slate-200 pt-4 text-sm">
                <div>
                    <dt class="text-xs font-medium text-slate-500">Customer</dt>
                    <dd class="mt-1 font-medium text-slate-900">
                        <a href="{{ route('admin.customers.show', $ticket->user) }}" class="hover:text-indigo-700 hover:underline">{{ $ticket->user->name }}</a>
                        @if ($ticket->user->is_suspended)
                            <span class="ml-1 inline-flex items-center rounded-full bg-rose-50 px-2 py-0.5 text-[11px] font-medium text-rose-700 ring-1 ring-inset ring-rose-600/20">Suspended</span>
                        @endif
                    </dd>
                    <dd class="text-xs text-slate-500">{{ $ticket->user->email }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Category</dt>
                    <dd class="mt-1 font-medium text-slate-900">{{ $ticket->category->name }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Service Tier</dt>
                    <dd class="mt-1 font-medium text-slate-900">
                        {{ $ticket->service_tier === \App\Enums\ServiceTier::Priority ? 'Priority / Fast-Track' : 'Standard' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Dibuat (WIB)</dt>
                    <dd class="mt-1 font-medium text-slate-900">{{ $ticket->created_at->format('d M Y, H:i \W\I\B') }}</dd>
                </div>
            </dl>
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            <div class="lg:col-span-2 space-y-6">
                @include('tickets._messages', ['renderedMessages' => $renderedMessages])

                @if ($ticket->status->isActive())
                    <section class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 space-y-4">
                        <h2 class="text-base font-semibold text-slate-900">Kirim Balasan Admin</h2>

                        <form method="POST" action="{{ route('admin.tickets.messages.store', $ticket) }}" enctype="multipart/form-data" class="space-y-4">
                            @csrf

                            <div>
                                <label for="body" class="block text-sm font-medium text-slate-700">Balasan Message</label>
                                <textarea
                                    id="body"
                                    name="body"
                                    rows="6"
                                    required
                                    maxlength="10000"
                                    placeholder="Tulis balasan untuk Customer di sini..."
                                    class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                                >{{ old('body') }}</textarea>
                                @error('body')
                                    <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
                                @enderror
                                <p class="mt-1.5 text-xs text-slate-500">
                                    Message bersifat permanen (append-only) dan tidak dapat diubah atau dihapus. Mendukung format Markdown dasar.
                                </p>
                            </div>

                            @include('tickets._attachment-input')

                            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-t border-slate-200 pt-4">
                                <div class="w-full sm:w-64">
                                    <label for="target_status" class="block text-xs font-medium text-slate-600">Status setelah kirim balasan</label>
                                    <select
                                        id="target_status"
                                        name="target_status"
                                        class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                                    >
                                        @foreach (\App\Enums\TicketStatus::cases() as $statusCase)
                                            <option value="{{ $statusCase->value }}" @selected(old('target_status', $defaultTargetStatus->value) === $statusCase->value)>
                                                {{ $statusCase === \App\Enums\TicketStatus::Closed ? 'Closed (Force-Close)' : $statusCase->label() }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('target_status')
                                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 shadow-xs cursor-pointer">
                                    Kirim Balasan
                                </button>
                            </div>
                        </form>
                    </section>
                @else
                    <section class="rounded-2xl border border-slate-200 bg-slate-50 p-5 sm:p-6 space-y-2">
                        <h2 class="text-sm font-semibold text-slate-900">Ticket ini sudah berstatus <strong>Closed</strong> (Read-Only)</h2>
                        <p class="text-sm text-slate-600">
                            {{ $closedByLabel }}@if ($ticket->closed_at) pada {{ $ticket->closed_at->format('d M Y, H:i \W\I\B') }}@endif. Balasan baru dan perubahan status ditolak pada Ticket berstatus <strong>Closed</strong>.
                        </p>
                    </section>
                @endif
            </div>

            <aside class="space-y-6">
                <section class="rounded-2xl border border-slate-200 bg-white p-6 space-y-4">
                    <h2 class="text-base font-semibold text-slate-900">Triase Ticket</h2>

                    @if ($ticket->status->isActive())
                        <form
                            method="POST"
                            action="{{ route('admin.tickets.update', $ticket) }}"
                            onsubmit="if (this.status.value === 'closed') return confirm('Yakin ingin force-close Ticket ini ke Closed? Ticket yang sudah Closed bersifat permanen dan read-only.');"
                            class="space-y-4"
                        >
                            @csrf
                            @method('PATCH')

                            <div>
                                <label for="status" class="block text-sm font-medium text-slate-700">Status</label>
                                <select
                                    id="status"
                                    name="status"
                                    class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                                >
                                    @foreach (\App\Enums\TicketStatus::cases() as $statusCase)
                                        <option value="{{ $statusCase->value }}" @selected(old('status', $ticket->status->value) === $statusCase->value)>
                                            {{ $statusCase === \App\Enums\TicketStatus::Closed ? 'Closed (Force-Close)' : $statusCase->label() }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="internal_priority" class="block text-sm font-medium text-slate-700">Internal Priority</label>
                                <select
                                    id="internal_priority"
                                    name="internal_priority"
                                    class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                                >
                                    @foreach (\App\Enums\InternalPriority::cases() as $priorityCase)
                                        <option value="{{ $priorityCase->value }}" @selected(old('internal_priority', $ticket->internal_priority->value) === $priorityCase->value)>
                                            {{ $priorityCase->label() }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('internal_priority')
                                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="category_id" class="block text-sm font-medium text-slate-700">Category</label>
                                <select
                                    id="category_id"
                                    name="category_id"
                                    class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                                >
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" @selected((int) old('category_id', $ticket->category_id) === $category->id)>
                                            {{ $category->name }}@if (! $category->is_active) (Nonaktif)@endif
                                        </option>
                                    @endforeach
                                </select>
                                @error('category_id')
                                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <button type="submit" class="w-full inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50 cursor-pointer">
                                Simpan Triase
                            </button>
                        </form>
                    @else
                        <dl class="space-y-3 text-sm">
                            <div>
                                <dt class="text-xs font-medium text-slate-500">Status</dt>
                                <dd class="mt-1">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $ticket->status->badgeClasses() }}">
                                        {{ $ticket->status->label() }}
                                    </span>
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium text-slate-500">Internal Priority</dt>
                                <dd class="mt-1">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $ticket->internal_priority->badgeClasses() }}">
                                        {{ $ticket->internal_priority->label() }}
                                    </span>
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium text-slate-500">Category</dt>
                                <dd class="mt-1 font-medium text-slate-900">{{ $ticket->category->name }}</dd>
                            </div>
                        </dl>
                    @endif
                </section>

                {{-- Panel Internal Notes & Spam archive akan ditambahkan di #8 --}}
            </aside>
        </div>
    </div>
</x-layouts.app>
