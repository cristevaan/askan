<?php

namespace Tests\Feature;

use App\Models\Category;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategorySeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_fresh_database_seeds_three_default_active_categories_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $categories = Category::query()->orderBy('sort_order')->get();

        $this->assertCount(3, $categories);
        $this->assertSame(
            ['Pertanyaan Umum', 'Laporan Bug', 'Permintaan Fitur'],
            $categories->pluck('name')->all(),
        );
        $this->assertSame(
            ['pertanyaan-umum', 'laporan-bug', 'permintaan-fitur'],
            $categories->pluck('slug')->all(),
        );
        $this->assertTrue($categories->every(fn (Category $category) => $category->is_active));
    }
}
