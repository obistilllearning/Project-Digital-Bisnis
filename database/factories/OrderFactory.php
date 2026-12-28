<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        $items = fake()->numberBetween(1, 5);
        $total = fake()->numberBetween(10, 200) * 1000;
        $time = fake()->dateTimeBetween('-30 days', 'now');

        return [
            'transaction_time' => $time,
            'total_price' => $total,
            'subtotal' => $total,
            'total_item' => $items,
            'kasir_id' => User::where('roles', 'kasir')->inRandomOrder()->value('id')
                ?? User::factory(),
            'payment_method' => fake()->randomElement(['cash', 'qris', 'transfer']),
            'status' => Order::STATUS_PAID,
            'amount_paid' => $total,
            'change_amount' => 0,
            // Tanggal record = tanggal transaksi supaya grafik/laporan konsisten.
            'created_at' => $time,
            'updated_at' => $time,
        ];
    }
}
