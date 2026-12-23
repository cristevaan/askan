<x-layouts.app title="Lupa Kata Sandi" :full-height="true">
    <div class="w-full max-w-md mx-auto">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xs">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Lupa Kata Sandi</h1>
            <p class="mt-1.5 text-sm text-slate-600">
                Masukkan alamat email akun Anda. Kami akan mengirimkan tautan satu kali untuk mengatur ulang kata sandi.
            </p>

            <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700">Alamat Email</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="email"
                        class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                    >
                    @error('email')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 shadow-xs cursor-pointer">
                    Kirim Tautan Atur Ulang
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-slate-600">
                <a href="{{ route('login') }}" class="font-medium text-indigo-600 hover:text-indigo-500">Kembali ke halaman Masuk</a>
            </p>
        </div>
    </div>
</x-layouts.app>
