<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        Product::factory()->count(30)->create();

        // Pastikan ada beberapa produk stok menipis untuk demo dashboard (Step 10).
        Product::inRandomOrder()->limit(3)->update(['stock' => 3]);
    }
}
