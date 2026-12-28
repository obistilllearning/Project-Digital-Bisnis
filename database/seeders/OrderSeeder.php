<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $products = Product::all(['id', 'price']);

        // 50 order 30 hari terakhir + 5 order hari ini (supaya dashboard "hari ini" tidak kosong).
        $orders = Order::factory()->count(50)->make()
            ->concat(Order::factory()->count(5)->make()->each(function (Order $o) {
                $time = today()->setTime(rand(8, max(8, now()->hour)), rand(0, 59));
                $o->transaction_time = $time;
                $o->created_at = $o->updated_at = $time;
            }))
            ->sortBy(fn (Order $o) => $o->transaction_time)
            ->values();

        $counter = [];

        foreach ($orders as $order) {
            // Nomor invoice mengikuti tanggal transaksi: INV-YYYYMMDD-0001.
            $day = Carbon::parse($order->transaction_time)->format('Ymd');
            $counter[$day] = ($counter[$day] ?? 0) + 1;
            $order->order_number = 'INV-'.$day.'-'.str_pad($counter[$day], 4, '0', STR_PAD_LEFT);
            $order->save();

            // Buat item dulu, lalu hitung ulang total order dari item.
            $total = 0;
            $qtyTotal = 0;
            foreach ($products->random(rand(1, 4)) as $product) {
                $qty = rand(1, 3);
                $sub = $product->price * $qty;
                $order->orderItems()->create([
                    'product_id' => $product->id,
                    'quantity' => $qty,
                    'total_price' => $sub,
                ]);
                $total += $sub;
                $qtyTotal += $qty;
            }

            // Tunai: pelanggan bayar dibulatkan ke atas per Rp 5.000, sisanya kembalian.
            $paid = $order->payment_method === 'cash' ? (int) (ceil($total / 5000) * 5000) : $total;

            $order->update([
                'total_price' => $total,
                'subtotal' => $total,
                'amount_paid' => $paid,
                'change_amount' => $paid - $total,
                'total_item' => $qtyTotal,
            ]);
        }
    }
}
