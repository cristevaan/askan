<x-layouts.app title="Buat Ticket Baru">
    <div class="max-w-3xl mx-auto space-y-6">
        <div class="flex items-center justify-between gap-4">
            <a href="{{ route('tickets.index') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">
                &larr; Kembali ke Portal Ticket
            </a>

            <div class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-600">
                Kuota Active Ticket: <span class="font-semibold {{ $isQuotaFull ? 'text-amber-700' : 'text-slate-900' }}">{{ $activeCount }} / {{ $quota }}</span>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 space-y-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Buat Ticket Baru</h1>
                <p class="mt-1 text-sm text-slate-600">
                    Sampaikan pertanyaan, laporan bug, atau permintaan fitur secara pribadi kepada Admin. Deskripsi awal akan tersimpan permanen sebagai Message pertama dalam thread.
                </p>
            </div>

            @if (! $isVerified)
                <div role="alert" class="rounded-xl border border-amber-200 bg-amber-50 p-4 space-y-3">
                    <div class="space-y-1">
                        <h2 class="text-sm font-semibold text-amber-900">Email Anda belum diverifikasi</h2>
                        <p class="text-sm text-amber-800">
                            Verifikasi email diperlukan sebelum Anda dapat membuat Ticket baru. Silakan periksa kotak masuk email Anda atau kirim ulang tautan verifikasi.
                        </p>
                    </div>

                    <form method="POST" action="{{ route('verification.send') }}">
                        @csrf
                        <button type="submit" class="rounded-lg bg-amber-600 px-4 py-2 text-sm font-medium text-white hover:bg-amber-700 cursor-pointer">
                            Kirim Ulang Verifikasi
                        </button>
                    </form>
                </div>
            @elseif ($categories->isEmpty())
                <div role="alert" class="rounded-xl border border-slate-200 bg-slate-50 p-5 space-y-1">
                    <h2 class="text-sm font-semibold text-slate-900">Pengajuan Ticket sementara tidak tersedia</h2>
                    <p class="text-sm text-slate-600">
                        Saat ini belum ada Category aktif yang dapat dipilih. Silakan kembali lagi beberapa saat lagi.
                    </p>
                </div>
            @elseif ($isQuotaFull)
                <div role="alert" class="rounded-xl border border-amber-200 bg-amber-50 p-5 space-y-1">
                    <h2 class="text-sm font-semibold text-amber-900">Kuota Active Ticket Anda sudah penuh ({{ $activeCount }} / {{ $quota }})</h2>
                    <p class="text-sm text-amber-800">
                        Ticket berstatus <strong>Open</strong>, <strong>In Progress</strong>, <strong>Waiting for Customer</strong>, dan <strong>Resolved</strong> masih dihitung dalam kuota aktif. Tutup atau selesaikan Ticket aktif Anda terlebih dahulu untuk membuat Ticket baru.
                    </p>
                </div>
            @else
                <form method="POST" action="{{ route('tickets.store') }}" enctype="multipart/form-data" class="space-y-5">
                    @csrf

                    @error('email')
                        <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $message }}</div>
                    @enderror

                    @error('quota')
                        <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $message }}</div>
                    @enderror

                    <div>
                        <label for="category_id" class="block text-sm font-medium text-slate-700">Category</label>
                        <select
                            id="category_id"
                            name="category_id"
                            required
                            class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                        >
                            <option value="">Pilih Category</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('category_id')
                            <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="subject" class="block text-sm font-medium text-slate-700">Subjek</label>
                        <input
                            id="subject"
                            name="subject"
                            type="text"
                            maxlength="255"
                            required
                            value="{{ old('subject') }}"
                            placeholder="Ringkasan singkat masalah atau pertanyaan Anda"
                            class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                        >
                        @error('subject')
                            <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="body" class="block text-sm font-medium text-slate-700">Deskripsi Awal</label>
                        <textarea
                            id="body"
                            name="body"
                            rows="7"
                            maxlength="10000"
                            required
                            placeholder="Jelaskan detail masalah, langkah reproduksi, atau kebutuhan Anda..."
                            class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                        >{{ old('body') }}</textarea>
                        <p class="mt-1.5 text-xs text-slate-500">
                            Mendukung format Markdown dasar (tebal, miring, daftar, kode, tautan aman). Tag HTML berbahaya disaring otomatis oleh server.
                        </p>
                        @error('body')
                            <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    @include('tickets._attachment-input')

                    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3 pt-2">
                        <a href="{{ route('tickets.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                            Batal
                        </a>
                        <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-indigo-700 shadow-xs cursor-pointer">
                            Kirim Ticket
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</x-layouts.app>
