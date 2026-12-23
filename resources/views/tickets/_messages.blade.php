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

            @if ($message->attachments->isNotEmpty())
                <div class="border-t {{ $isAdminSender ? 'border-indigo-100' : 'border-slate-100' }} pt-3 space-y-2">
                    <p class="text-xs font-medium text-slate-500">Lampiran ({{ $message->attachments->count() }})</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach ($message->attachments as $attachment)
                            @php
                                $attachmentUrl = route('attachments.show', $attachment);
                            @endphp
                            @if ($attachment->isImage())
                                <a
                                    href="{{ $attachmentUrl }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="group block overflow-hidden rounded-xl border border-slate-200 bg-white hover:border-indigo-300"
                                >
                                    <img
                                        src="{{ $attachmentUrl }}"
                                        alt="{{ $attachment->original_name }}"
                                        loading="lazy"
                                        class="h-40 w-full object-cover bg-slate-50"
                                    >
                                    <div class="flex items-center justify-between gap-2 px-3 py-2 text-xs">
                                        <span class="truncate font-medium text-slate-700 group-hover:text-indigo-700">{{ $attachment->original_name }}</span>
                                        <span class="shrink-0 text-slate-500">{{ $attachment->formattedSize() }}</span>
                                    </div>
                                </a>
                            @else
                                <a
                                    href="{{ $attachmentUrl }}"
                                    class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm hover:border-indigo-300 hover:bg-indigo-50/40"
                                >
                                    <div class="min-w-0">
                                        <p class="truncate text-xs font-medium text-slate-800">{{ $attachment->original_name }}</p>
                                        <p class="text-xs text-slate-500">{{ $attachment->formattedSize() }}</p>
                                    </div>
                                    <span class="shrink-0 rounded-md bg-slate-100 px-2 py-1 text-xs font-medium text-indigo-700">Unduh</span>
                                </a>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endif
        </article>
    @endforeach
</section>
