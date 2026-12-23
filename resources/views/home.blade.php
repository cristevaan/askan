<x-layouts.app title="Askan" :full-height="true">
    <section class="py-10 sm:py-16 text-center max-w-2xl mx-auto">
        <div class="inline-flex items-center rounded-full bg-indigo-50 px-3 py-1 text-xs font-medium text-indigo-700 ring-1 ring-inset ring-indigo-600/20 mb-6">
            Saluran Dukungan Pribadi &amp; Terstruktur
        </div>

        <h1 class="text-3xl sm:text-5xl font-bold tracking-tight text-slate-900 leading-tight">
            Kirim pertanyaan, laporan bug, atau permintaan fitur langsung ke Admin.
        </h1>

        <p class="mt-5 text-base sm:text-lg text-slate-600 leading-relaxed">
            Askan membantu setiap <strong>Customer</strong> memantau status <strong>Ticket</strong> secara privat dalam satu tempat&mdash;tanpa pesan tercecer di chat atau email.
        </p>

        <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-3">
            <a href="{{ route('register') }}" class="w-full sm:w-auto rounded-lg bg-indigo-600 px-6 py-3 text-sm font-semibold text-white shadow-xs hover:bg-indigo-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">
                Daftar Akun Customer
            </a>
            <a href="{{ route('login') }}" class="w-full sm:w-auto rounded-lg border border-slate-300 bg-white px-6 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Masuk
            </a>
        </div>

        <div class="mt-10 grid grid-cols-1 sm:grid-cols-3 gap-4 text-left">
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <h2 class="text-sm font-semibold text-slate-900">Privat &amp; Aman</h2>
                <p class="mt-1 text-xs text-slate-600">Setiap Ticket hanya dapat dilihat oleh Anda dan Admin.</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <h2 class="text-sm font-semibold text-slate-900">Status Jelas</h2>
                <p class="mt-1 text-xs text-slate-600">Pantau alur dari Open hingga Closed dalam waktu WIB.</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <h2 class="text-sm font-semibold text-slate-900">Notifikasi Email</h2>
                <p class="mt-1 text-xs text-slate-600">Dapatkan pemberitahuan singkat setiap kali ada balasan baru.</p>
            </div>
        </div>
    </section>
</x-layouts.app>
