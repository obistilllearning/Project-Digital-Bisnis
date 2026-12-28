<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            // Nama bisa kembar; slug tetap unik karena dedup otomatis di Category::booted().
            'name' => fake()->randomElement(['Makanan', 'Minuman', 'Snack', 'Dessert', 'Kopi', 'Roti']),
            'description' => fake()->sentence(),
            'icon' => fake()->randomElement(['tag', 'cube', 'gift', 'cake', 'coffee', 'sparkles']),
            'color' => fake()->randomElement(['#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6', '#EC4899']),
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
