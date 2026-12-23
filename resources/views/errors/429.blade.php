<x-layouts.app title="Terlalu Banyak Permintaan" :full-height="true">
    <section class="max-w-md mx-auto rounded-2xl border border-slate-200 bg-white p-8 text-center space-y-4">
        <div class="mx-auto inline-flex h-12 w-12 items-center justify-center rounded-full bg-amber-50 text-amber-700 font-bold text-sm ring-1 ring-inset ring-amber-600/20">
            429
        </div>
        <h1 class="text-xl font-bold tracking-tight text-slate-900">Terlalu Banyak Permintaan</h1>
        <p class="text-sm text-slate-600">
            {{ $message ?? 'Permintaan Anda melebihi batas sementara. Silakan tunggu beberapa saat lalu coba kembali.' }}
        </p>
        <div class="pt-2">
            <a href="{{ url()->previous(route('home')) }}" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                Kembali
            </a>
        </div>
    </section>
</x-layouts.app>
