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

        @if ($ticket->trashed())
            <div role="alert" class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4">
                <div class="space-y-0.5">
                    <h2 class="text-sm font-semibold text-rose-900">Ticket ini diarsipkan sebagai Spam</h2>
                    <p class="text-xs text-rose-800">
                        Diarsipkan pada {{ $ticket->deleted_at->format('d M Y, H:i \W\I\B') }}. Ticket disembunyikan dari portal Customer dan antrean aktif. Pulihkan untuk mengembalikannya ke status <strong>{{ $ticket->status->label() }}</strong>.
                    </p>
                </div>
                <form method="POST" action="{{ route('admin.tickets.restore', $ticket) }}" class="shrink-0">
                    @csrf
                    <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800 cursor-pointer">
                        Restore Ticket
                    </button>
                </form>
            </div>
        @endif

        <section class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-mono text-xs font-semibold text-indigo-700">{{ $ticket->ticket_code }}</span>
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $ticket->status->badgeClasses() }}">
                            {{ $ticket->status->label() }}
                        </span>
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $ticket->internal_priority->badgeClasses() }}">
                            Internal Priority: {{ $ticket->internal_priority->label() }}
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
                        {{ $ticket->service_tier->label() }}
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

                @if ($ticket->trashed())
                    <section class="rounded-2xl border border-rose-200 bg-rose-50/70 p-5 sm:p-6 space-y-2">
                        <h2 class="text-sm font-semibold text-rose-900">Balasan dinonaktifkan (Spam)</h2>
                        <p class="text-sm text-rose-800">
                            Pulihkan Ticket ini terlebih dahulu jika Anda ingin mengirim balasan atau mengubah triase.
                        </p>
                    </section>
                @elseif ($ticket->status->isActive())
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
                                >{{ $errors->note->any() ? '' : old('body') }}</textarea>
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

                    @if (! $ticket->trashed() && $ticket->status->isActive())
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

                    @if (! $ticket->trashed())
                        <form
                            method="POST"
                            action="{{ route('admin.tickets.destroy', $ticket) }}"
                            onsubmit="return confirm('Yakin ingin mengarsipkan Ticket ini sebagai spam? Ticket akan disembunyikan dari Customer dan kuota Ticket aktifnya langsung dibebaskan.');"
                            class="border-t border-slate-200 pt-4"
                        >
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-full inline-flex items-center justify-center rounded-lg border border-rose-300 bg-rose-50 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">
                                Arsipkan sebagai Spam
                            </button>
                        </form>
                    @endif
                </section>

                <section class="rounded-2xl border border-amber-200 bg-amber-50/70 p-6 space-y-4" aria-label="Internal Notes — Hanya Admin">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h2 class="text-base font-semibold text-amber-950">Internal Notes — Hanya Admin</h2>
                            <p class="mt-0.5 text-xs text-amber-800">
                                Catatan privat ini tidak pernah ditampilkan atau dikirimkan kepada Customer.
                            </p>
                        </div>
                        <span class="inline-flex shrink-0 items-center rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-900 ring-1 ring-inset ring-amber-600/20">
                            Privat
                        </span>
                    </div>

                    @error('body', 'note')
                        <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700">
                            {{ $message }}
                        </div>
                    @enderror

                    @if ($ticket->internalNotes->isEmpty())
                        <p class="rounded-xl border border-dashed border-amber-300 bg-amber-50 px-4 py-3 text-xs text-amber-800">
                            Belum ada Internal Note untuk Ticket ini.
                        </p>
                    @else
                        <ul class="space-y-3">
                            @foreach ($ticket->internalNotes as $note)
                                <li
                                    x-data="{ editing: false }"
                                    class="rounded-xl border border-amber-200 bg-white/90 p-4 space-y-2"
                                >
                                    <div class="flex items-center justify-between gap-2 text-xs text-amber-900/80">
                                        <span class="font-semibold text-amber-950">{{ $note->admin->name }}</span>
                                        <time datetime="{{ $note->created_at->toIso8601String() }}">
                                            {{ $note->created_at->format('d M Y, H:i \W\I\B') }}@if ($note->updated_at->gt($note->created_at)) (diedit)@endif
                                        </time>
                                    </div>

                                    <div x-show="!editing" class="space-y-3">
                                        <p class="whitespace-pre-line break-words text-sm text-slate-800">{{ $note->body }}</p>

                                        @if (! $ticket->trashed())
                                            <div class="flex items-center gap-3 border-t border-amber-100 pt-2">
                                                <button
                                                    type="button"
                                                    @click="editing = true"
                                                    class="text-xs font-medium text-amber-900 hover:underline cursor-pointer"
                                                >
                                                    Edit
                                                </button>

                                                <form
                                                    method="POST"
                                                    action="{{ route('admin.tickets.notes.destroy', [$ticket, $note]) }}"
                                                    onsubmit="return confirm('Yakin ingin menghapus Internal Note ini?');"
                                                >
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-xs font-medium text-rose-700 hover:underline cursor-pointer">
                                                        Hapus
                                                    </button>
                                                </form>
                                            </div>
                                        @endif
                                    </div>

                                    @if (! $ticket->trashed())
                                        <form
                                            x-show="editing"
                                            x-cloak
                                            method="POST"
                                            action="{{ route('admin.tickets.notes.update', [$ticket, $note]) }}"
                                            class="space-y-2"
                                        >
                                            @csrf
                                            @method('PATCH')
                                            <label for="note-body-{{ $note->id }}" class="sr-only">Edit Internal Note</label>
                                            <textarea
                                                id="note-body-{{ $note->id }}"
                                                name="body"
                                                rows="3"
                                                required
                                                maxlength="10000"
                                                class="block w-full rounded-lg border border-amber-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-xs focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/20"
                                            >{{ $note->body }}</textarea>
                                            <div class="flex items-center gap-2">
                                                <button type="submit" class="inline-flex items-center rounded-lg bg-amber-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-800 cursor-pointer">
                                                    Simpan
                                                </button>
                                                <button type="button" @click="editing = false" class="inline-flex items-center rounded-lg border border-amber-300 bg-white px-3 py-1.5 text-xs font-medium text-amber-900 hover:bg-amber-50 cursor-pointer">
                                                    Batal
                                                </button>
                                            </div>
                                        </form>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @if (! $ticket->trashed())
                        <form method="POST" action="{{ route('admin.tickets.notes.store', $ticket) }}" class="space-y-2.5 border-t border-amber-200 pt-4">
                            @csrf
                            <div>
                                <label for="note-body" class="block text-xs font-medium text-amber-950">Tambah Internal Note</label>
                                <textarea
                                    id="note-body"
                                    name="body"
                                    rows="3"
                                    required
                                    maxlength="10000"
                                    placeholder="Tulis catatan internal khusus Admin..."
                                    class="mt-1 block w-full rounded-lg border border-amber-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-xs focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/20"
                                ></textarea>
                            </div>
                            <button type="submit" class="w-full inline-flex items-center justify-center rounded-lg bg-amber-700 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-800 cursor-pointer">
                                Simpan Note
                            </button>
                        </form>
                    @endif
                </section>
            </aside>
        </div>
    </div>
</x-layouts.app>
