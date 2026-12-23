<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = Category::query()
            ->withCount(['tickets as total_tickets_count' => fn ($query) => $query->withTrashed()])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin.categories.index', [
            'categories' => $categories,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateCategory($request);

        Category::query()->create([
            'name' => trim($validated['name']),
            'slug' => $validated['slug'],
            'description' => $validated['description'] !== null ? trim($validated['description']) : null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        return redirect()
            ->route('admin.categories.index')
            ->with('status', "Category \"{$validated['name']}\" berhasil ditambahkan.");
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $this->validateCategory($request, $category);

        $category->update([
            'name' => trim($validated['name']),
            'slug' => $validated['slug'],
            'description' => $validated['description'] !== null ? trim($validated['description']) : null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $category->is_active,
        ]);

        return redirect()
            ->route('admin.categories.index')
            ->with('status', "Category \"{$category->name}\" berhasil diperbarui.");
    }

    public function toggle(Category $category): RedirectResponse
    {
        $category->update(['is_active' => ! $category->is_active]);

        $message = $category->is_active
            ? "Category \"{$category->name}\" telah diaktifkan."
            : "Category \"{$category->name}\" telah dinonaktifkan dan disembunyikan dari form Ticket baru.";

        return redirect()
            ->route('admin.categories.index')
            ->with('status', $message);
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->tickets()->withTrashed()->exists()) {
            return redirect()
                ->route('admin.categories.index')
                ->with('error', "Category \"{$category->name}\" tidak dapat dihapus karena masih digunakan oleh Ticket (termasuk yang diarsipkan sebagai spam). Nonaktifkan Category ini sebagai gantinya.");
        }

        $name = $category->name;
        $category->delete();

        return redirect()
            ->route('admin.categories.index')
            ->with('status', "Category \"{$name}\" berhasil dihapus permanen.");
    }

    /**
     * @return array{name: string, slug: string, description: ?string, sort_order: ?int}
     */
    private function validateCategory(Request $request, ?Category $category = null): array
    {
        $rawSlug = trim((string) $request->input('slug', ''));
        $request->merge([
            'slug' => $rawSlug !== '' ? $rawSlug : Str::slug((string) $request->input('name', '')),
        ]);

        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => [
                'required',
                'string',
                'max:120',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('categories', 'slug')->ignore($category?->id),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama Category wajib diisi.',
            'name.max' => 'Nama Category maksimal 100 karakter.',
            'slug.required' => 'Slug Category wajib diisi atau harus dapat dibuat dari nama.',
            'slug.max' => 'Slug Category maksimal 120 karakter.',
            'slug.regex' => 'Slug Category hanya boleh berisi huruf kecil, angka, dan tanda hubung (-).',
            'slug.unique' => 'Slug Category sudah digunakan.',
            'description.max' => 'Deskripsi Category maksimal 1.000 karakter.',
            'sort_order.integer' => 'Urutan tampil harus berupa angka bulat.',
            'sort_order.min' => 'Urutan tampil minimal 0.',
        ]);
    }
}
