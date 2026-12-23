<x-layouts.app :title="$ticket->ticket_code . ' — ' . $ticket->subject">
    <div class="max-w-4xl mx-auto space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('tickets.index') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">
                &larr; Kembali ke Portal Ticket
            </a>

            <span class="font-mono text-xs font-semibold text-slate-500">{{ $ticket->ticket_code }}</span>
        </div>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-mono text-xs font-semibold text-indigo-700">{{ $ticket->ticket_code }}</span>
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $ticket->status->badgeClasses() }}">
                            {{ $ticket->status->label() }}
                        </span>
                    </div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $ticket->subject }}</h1>
                </div>
            </div>

            <dl class="grid grid-cols-1 sm:grid-cols-3 gap-4 border-t border-slate-200 pt-4 text-sm">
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

        @error('status')
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                {{ $message }}
            </div>
        @enderror

        @if ($ticket->status === \App\Enums\TicketStatus::Resolved)
            <section class="rounded-2xl border border-emerald-300 bg-emerald-50 p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="space-y-1">
                    <h2 class="text-sm font-semibold text-emerald-900">Ticket telah ditandai Resolved oleh Admin</h2>
                    <p class="text-sm text-emerald-800">
                        Jika kendala Anda sudah selesai, silakan konfirmasi untuk menutup Ticket dan membebaskan kuota Active Ticket Anda. Jika masih ada kendala, kirim balasan di bawah untuk membuka kembali Ticket menjadi <strong>Open</strong>. Ticket akan otomatis berubah menjadi <strong>Closed</strong> setelah 7 hari tanpa balasan.
                    </p>
                </div>
                <form method="POST" action="{{ route('tickets.close', $ticket) }}" onsubmit="return confirm('Apakah Anda yakin ingin menutup Ticket ini? Ticket yang sudah Closed bersifat permanen dan tidak dapat dibuka kembali.')" class="shrink-0">
                    @csrf
                    <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 shadow-xs cursor-pointer">
                        Konfirmasi Selesai (Close)
                    </button>
                </form>
            </section>
        @endif

        <section class="space-y-4" aria-label="Percakapan Ticket">
            <h2 class="text-base font-semibold text-slate-900">Riwayat Message</h2>

            @foreach ($renderedMessages as $entry)
                @php
                    $message = $entry['message'];
                    $isAdminSender = $message->sender_role === \App\Enums\UserRole::Admin;
                @endphp

                <article class="rounded-2xl border {{ $isAdminSender ? 'border-indigo-200 bg-indigo-50/40' : 'border-slate-200 bg-white' }} p-5 sm:p-6 space-y-3">
                    <header class="flex flex-wrap items-center justify-between gap-2 border-b {{ $isAdminSender ? 'border-indigo-100' : 'border-slate-100' }} pb-3">
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-semibold text-slate-900">{{ $message->user->name }}</span>
                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $isAdminSender ? 'bg-indigo-50 text-indigo-700 ring-indigo-600/20' : 'bg-slate-100 text-slate-700 ring-slate-500/20' }}">
                                {{ $isAdminSender ? 'Admin' : 'Customer' }}
                            </span>
                        </div>
                        <time datetime="{{ $message->created_at->toIso8601String() }}" class="text-xs text-slate-500">
                            {{ $message->created_at->format('d M Y, H:i \W\I\B') }}
                        </time>
                    </header>

                    <div class="text-sm text-slate-800 leading-relaxed break-words space-y-2 [&_h1]:text-lg [&_h1]:font-semibold [&_h2]:text-base [&_h2]:font-semibold [&_h3]:text-sm [&_h3]:font-semibold [&_ul]:list-disc [&_ul]:pl-5 [&_ol]:list-decimal [&_ol]:pl-5 [&_blockquote]:border-l-4 [&_blockquote]:border-slate-300 [&_blockquote]:pl-3 [&_blockquote]:text-slate-600 [&_code]:rounded [&_code]:bg-slate-100 [&_code]:px-1.5 [&_code]:py-0.5 [&_code]:font-mono [&_code]:text-xs [&_pre]:overflow-x-auto [&_pre]:rounded-lg [&_pre]:bg-slate-900 [&_pre]:p-3 [&_pre]:text-slate-100 [&_pre_code]:bg-transparent [&_pre_code]:p-0 [&_a]:text-indigo-700 [&_a]:underline">
                        {!! $entry['html'] !!}
                    </div>
                </article>
            @endforeach
        </section>

        @if ($ticket->status->isActive())
            <section class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 space-y-4">
                <h2 class="text-base font-semibold text-slate-900">Kirim Balasan</h2>

                <form method="POST" action="{{ route('tickets.messages.store', $ticket) }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="body" class="block text-sm font-medium text-slate-700">Balasan Message</label>
                        <textarea
                            id="body"
                            name="body"
                            rows="5"
                            required
                            maxlength="10000"
                            placeholder="Tulis balasan Anda di sini..."
                            class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                        >{{ old('body') }}</textarea>
                        @error('body')
                            <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                        <p class="mt-1.5 text-xs text-slate-500">
                            Message yang dikirim bersifat permanen dan tidak dapat diubah atau dihapus. Mendukung format Markdown dasar.
                        </p>
                    </div>

                    <div class="flex items-center justify-end">
                        <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 shadow-xs cursor-pointer">
                            Kirim Balasan
                        </button>
                    </div>
                </form>

                @if ($ticket->status !== \App\Enums\TicketStatus::Resolved)
                    <div class="border-t border-slate-200 pt-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <p class="text-xs text-slate-500">
                            Masalah sudah terjawab atau ingin membatalkan pertanyaan? Tutup Ticket ini untuk langsung membebaskan kuota Active Ticket Anda.
                        </p>
                        <form method="POST" action="{{ route('tickets.close', $ticket) }}" onsubmit="return confirm('Apakah Anda yakin ingin menutup Ticket ini? Ticket yang sudah Closed bersifat permanen dan tidak dapat dibuka kembali.')" class="shrink-0">
                            @csrf
                            <button type="submit" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
                                Konfirmasi Selesai (Close)
                            </button>
                        </form>
                    </div>
                @endif
            </section>
        @else
            @php
                $closedByLabel = match ($ticket->closed_by_type) {
                    \App\Enums\ClosedByType::Customer => 'Ditutup oleh Customer',
                    \App\Enums\ClosedByType::Admin => 'Ditutup oleh Admin',
                    \App\Enums\ClosedByType::System => 'Ditutup otomatis oleh Sistem',
                    default => 'Ditutup',
                };
            @endphp
            <section class="rounded-2xl border border-slate-200 bg-slate-50 p-5 sm:p-6 space-y-3">
                <div class="space-y-1">
                    <h2 class="text-sm font-semibold text-slate-900">Ticket ini sudah berstatus <strong>Closed</strong> (Read-Only)</h2>
                    <p class="text-sm text-slate-600">
                        {{ $closedByLabel }}@if ($ticket->closed_at) pada {{ $ticket->closed_at->format('d M Y, H:i \W\I\B') }}@endif. Ticket yang sudah <strong>Closed</strong> bersifat permanen dan tidak dapat dibalas atau dibuka kembali. Silakan buat Ticket baru jika Anda masih memerlukan bantuan.
                    </p>
                </div>
                <div>
                    <a href="{{ route('tickets.create') }}" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white hover:bg-indigo-700 shadow-xs">
                        Buat Ticket Baru
                    </a>
                </div>
            </section>
        @endif
    </div>
</x-layouts.app>
