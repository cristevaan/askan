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
    </div>
</x-layouts.app>
