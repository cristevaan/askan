<x-layouts.app title="Kelola Kategori">
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Kelola Kategori</h1>
                <p class="mt-1 text-sm text-slate-600">
                    Atur daftar Category untuk pengelompokan Ticket. Category yang masih direferensikan oleh Ticket tidak dapat dihapus permanen—nonaktifkan sebagai gantinya.
                </p>
            </div>
        </div>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 space-y-4" aria-label="Tambah Category baru">
            <h2 class="text-base font-semibold text-slate-900">Tambah Category Baru</h2>

            <form method="POST" action="{{ route('admin.categories.store') }}" class="space-y-4">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4">
                    <div class="lg:col-span-4">
                        <label for="new-name" class="block text-sm font-medium text-slate-700">Nama Category</label>
                        <input
                            id="new-name"
                            type="text"
                            name="name"
                            value="{{ old('name') }}"
                            required
                            maxlength="100"
                            placeholder="Contoh: Bantuan Tagihan"
                            class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                        >
                        @error('name')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="lg:col-span-4">
                        <label for="new-slug" class="block text-sm font-medium text-slate-700">Slug <span class="font-normal text-slate-400">(opsional)</span></label>
                        <input
                            id="new-slug"
                            type="text"
                            name="slug"
                            value="{{ old('slug') }}"
                            maxlength="120"
                            placeholder="Otomatis dari nama jika dikosongkan"
                            class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                        >
                        @error('slug')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="lg:col-span-2">
                        <label for="new-sort-order" class="block text-sm font-medium text-slate-700">Urutan</label>
                        <input
                            id="new-sort-order"
                            type="number"
                            name="sort_order"
                            value="{{ old('sort_order', 0) }}"
                            min="0"
                            class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                        >
                        @error('sort_order')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="lg:col-span-2 flex items-end pb-2">
                        <input type="hidden" name="is_active" value="0">
                        <label for="new-is-active" class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                            <input
                                id="new-is-active"
                                type="checkbox"
                                name="is_active"
                                value="1"
                                @checked(old('is_active', '1') === '1' || old('is_active') === true)
                                class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                            >
                            Aktif
                        </label>
                    </div>
                </div>

                <div>
                    <label for="new-description" class="block text-sm font-medium text-slate-700">Deskripsi <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input
                        id="new-description"
                        type="text"
                        name="description"
                        value="{{ old('description') }}"
                        maxlength="1000"
                        placeholder="Penjelasan singkat penggunaan Category ini."
                        class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                    >
                    @error('description')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 shadow-xs cursor-pointer">
                        Tambah Category
                    </button>
                </div>
            </form>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white overflow-hidden" aria-label="Daftar Category">
            @if ($categories->isEmpty())
                <div class="p-10 text-center space-y-2">
                    <h2 class="text-base font-semibold text-slate-900">Belum ada Category</h2>
                    <p class="text-sm text-slate-600">Tambahkan Category pertama melalui formulir di atas.</p>
                </div>
            @else
                <ul class="divide-y divide-slate-200">
                    @foreach ($categories as $category)
                        <li x-data="{ editing: false }" class="p-5 sm:p-6 space-y-4">
                            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-base font-semibold text-slate-900">{{ $category->name }}</span>
                                        <span class="font-mono text-xs text-slate-500">{{ $category->slug }}</span>
                                        @if ($category->is_active)
                                            <span class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20">Aktif</span>
                                        @else
                                            <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600 ring-1 ring-inset ring-slate-500/20">Nonaktif</span>
                                        @endif
                                    </div>
                                    @if ($category->description)
                                        <p class="text-sm text-slate-600">{{ $category->description }}</p>
                                    @endif
                                    <div class="text-xs text-slate-500">
                                        Urutan: {{ $category->sort_order }} &middot; Total Ticket (termasuk spam): {{ $category->total_tickets_count }}
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <button
                                        type="button"
                                        @click="editing = !editing"
                                        class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
                                    >
                                        <span x-show="!editing">Edit</span>
                                        <span x-show="editing" x-cloak>Tutup</span>
                                    </button>

                                    <form method="POST" action="{{ route('admin.categories.toggle', $category) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium {{ $category->is_active ? 'text-amber-700 hover:bg-amber-50' : 'text-emerald-700 hover:bg-emerald-50' }} cursor-pointer">
                                            {{ $category->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>

                                    <form
                                        method="POST"
                                        action="{{ route('admin.categories.destroy', $category) }}"
                                        onsubmit="return confirm('Yakin ingin menghapus permanen Category {{ $category->name }}?');"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50 cursor-pointer"
                                        >
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <form
                                x-show="editing"
                                x-cloak
                                method="POST"
                                action="{{ route('admin.categories.update', $category) }}"
                                class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-3"
                            >
                                @csrf
                                @method('PATCH')

                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
                                    <div class="lg:col-span-4">
                                        <label for="cat-name-{{ $category->id }}" class="block text-xs font-medium text-slate-700">Nama Category</label>
                                        <input
                                            id="cat-name-{{ $category->id }}"
                                            type="text"
                                            name="name"
                                            value="{{ $category->name }}"
                                            required
                                            maxlength="100"
                                            class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                                        >
                                    </div>
                                    <div class="lg:col-span-4">
                                        <label for="cat-slug-{{ $category->id }}" class="block text-xs font-medium text-slate-700">Slug</label>
                                        <input
                                            id="cat-slug-{{ $category->id }}"
                                            type="text"
                                            name="slug"
                                            value="{{ $category->slug }}"
                                            required
                                            maxlength="120"
                                            class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                                        >
                                    </div>
                                    <div class="lg:col-span-2">
                                        <label for="cat-sort-{{ $category->id }}" class="block text-xs font-medium text-slate-700">Urutan</label>
                                        <input
                                            id="cat-sort-{{ $category->id }}"
                                            type="number"
                                            name="sort_order"
                                            value="{{ $category->sort_order }}"
                                            min="0"
                                            class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                                        >
                                    </div>
                                    <div class="lg:col-span-2 flex items-end pb-1.5">
                                        <input type="hidden" name="is_active" value="0">
                                        <label for="cat-active-{{ $category->id }}" class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                                            <input
                                                id="cat-active-{{ $category->id }}"
                                                type="checkbox"
                                                name="is_active"
                                                value="1"
                                                @checked($category->is_active)
                                                class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                            >
                                            Aktif
                                        </label>
                                    </div>
                                </div>

                                <div>
                                    <label for="cat-desc-{{ $category->id }}" class="block text-xs font-medium text-slate-700">Deskripsi</label>
                                    <input
                                        id="cat-desc-{{ $category->id }}"
                                        type="text"
                                        name="description"
                                        value="{{ $category->description }}"
                                        maxlength="1000"
                                        class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                                    >
                                </div>

                                <div class="flex justify-end gap-2">
                                    <button type="button" @click="editing = false" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
                                        Batal
                                    </button>
                                    <button type="submit" class="rounded-lg bg-indigo-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700 cursor-pointer">
                                        Simpan Perubahan
                                    </button>
                                </div>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-layouts.app>
