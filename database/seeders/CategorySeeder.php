<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $cats = [
            ['name' => 'Makanan', 'icon' => 'cube', 'color' => '#F59E0B', 'description' => 'Menu makanan berat.'],
            ['name' => 'Minuman', 'icon' => 'coffee', 'color' => '#3B82F6', 'description' => 'Minuman dingin dan panas.'],
            ['name' => 'Snack', 'icon' => 'gift', 'color' => '#10B981', 'description' => 'Camilan dan gorengan.'],
            ['name' => 'Dessert', 'icon' => 'cake', 'color' => '#EC4899', 'description' => 'Makanan penutup manis.'],
        ];

        // firstOrCreate → aman dijalankan ulang tanpa duplikat.
        foreach ($cats as $i => $c) {
            Category::firstOrCreate(['name' => $c['name']], $c + ['sort_order' => $i, 'is_active' => true]);
        }
    }
}
