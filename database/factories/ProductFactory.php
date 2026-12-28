<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /** Nama produk per kategori supaya data demo masuk akal. */
    private const NAMES = [
        'Makanan' => ['Nasi Goreng', 'Mie Ayam', 'Bakso', 'Ayam Geprek', 'Soto Ayam', 'Sate Ayam', 'Nasi Uduk', 'Gado-gado'],
        'Minuman' => ['Es Teh', 'Kopi Susu', 'Es Jeruk', 'Teh Tarik', 'Jus Alpukat', 'Air Mineral', 'Es Cokelat'],
        'Snack' => ['Pisang Goreng', 'Kentang Goreng', 'Cireng', 'Tahu Crispy', 'Risoles', 'Lumpia'],
        'Dessert' => ['Roti Bakar', 'Es Campur', 'Pudding Cokelat', 'Klepon', 'Martabak Manis', 'Es Krim'],
    ];

    private const VARIANTS = ['Spesial', 'Original', 'Pedas', 'Jumbo', 'Mini', 'Keju', 'Komplit', 'Manis'];

    public function definition(): array
    {
        $category = Category::inRandomOrder()->first();
        $pool = self::NAMES[$category?->name] ?? array_merge(...array_values(self::NAMES));
        $categoryKey = match ($category?->name) {
            'Minuman' => 'drink',
            'Snack', 'Dessert' => 'snack',
            default => 'food',
        };

        return [
            'name' => fake()->randomElement($pool).' '.fake()->randomElement(self::VARIANTS),
            'description' => fake()->paragraph(2),
            'price' => fake()->numberBetween(5, 50) * 1000,
            'stock' => fake()->numberBetween(0, 100),
            'category' => $categoryKey, // backward-compat kolom lama
            'category_id' => $category?->id,
            'is_best_seller' => fake()->boolean(20),
        ];
    }
}
