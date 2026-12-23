<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            [
                'name' => 'Pertanyaan Umum',
                'slug' => 'pertanyaan-umum',
                'description' => 'Pertanyaan umum seputar produk atau penggunaan layanan.',
                'sort_order' => 1,
            ],
            [
                'name' => 'Laporan Bug',
                'slug' => 'laporan-bug',
                'description' => 'Laporkan kendala teknis atau perilaku aplikasi yang tidak sesuai.',
                'sort_order' => 2,
            ],
            [
                'name' => 'Permintaan Fitur',
                'slug' => 'permintaan-fitur',
                'description' => 'Ajukan saran peningkatan atau fitur baru.',
                'sort_order' => 3,
            ],
        ];

        foreach ($defaults as $category) {
            Category::query()->updateOrCreate(
                ['slug' => $category['slug']],
                [
                    'name' => $category['name'],
                    'description' => $category['description'],
                    'is_active' => true,
                    'sort_order' => $category['sort_order'],
                ],
            );
        }
    }
}
