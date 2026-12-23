<x-layouts.app title="Verifikasi Email" :full-height="true">
    <div class="w-full max-w-md mx-auto">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xs space-y-5">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Verifikasi Alamat Email</h1>
                <p class="mt-2 text-sm text-slate-600 leading-relaxed">
                    Kami telah mengirimkan tautan verifikasi ke <strong>{{ auth()->user()->email }}</strong>. Verifikasi email diperlukan sebelum Anda dapat membuat Ticket baru.
                </p>
            </div>

            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 shadow-xs cursor-pointer">
                    Kirim Ulang Verifikasi
                </button>
            </form>

            <div class="flex items-center justify-between pt-2 text-sm">
                <a href="{{ route('tickets.index') }}" class="font-medium text-indigo-600 hover:text-indigo-500">
                    Ke Portal Ticket
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="font-medium text-slate-600 hover:text-slate-900 cursor-pointer">
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
