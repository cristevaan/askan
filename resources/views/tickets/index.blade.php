<x-layouts.app title="Portal Ticket">
    <div class="space-y-6">
        @if (! auth()->user()->hasVerifiedEmail())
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

        <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Portal Ticket</h1>
            <p class="mt-2 text-sm text-slate-600">
                Selamat datang, {{ auth()->user()->name }}. Di sini Anda dapat melihat dan memantau seluruh Ticket pribadi Anda.
            </p>
        </div>
    </div>
</x-layouts.app>
