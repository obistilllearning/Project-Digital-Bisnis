<?php

namespace App\Actions;

use App\Models\CashSession;
use App\Models\Order;
use App\Models\Product;
use App\Models\Promo;
use App\Models\Tax;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Buat order dari aplikasi kasir. Server-authoritative:
 * harga, subtotal, diskon, pajak, total, dan kembalian dihitung di sini dari database,
 * bukan dipercaya dari client.
 */
class CreateOrder
{
    /**
     * @param  array{items: list<array{product_id:int, quantity:int}>, payment_method:string, amount_paid:int,
     *               tax?:int|null, promo_id?:int|null, promo_code?:string|null, customer_name?:string|null,
     *               notes?:string|null, transaction_time?:string|null}  $data
     */
    public function __invoke(User $kasir, array $data): Order
    {
        $session = CashSession::currentFor($kasir->id);
        if (! $session) {
            throw ValidationException::withMessages(['cash_session' => __('Buka shift dulu sebelum membuat order.')]);
        }

        return DB::transaction(function () use ($kasir, $data, $session) {
            // Gabungkan item dengan produk yang sama, lalu kunci baris produk (hindari stok minus saat order bersamaan).
            $qtyByProduct = collect($data['items'])->groupBy('product_id')->map(fn ($g) => (int) $g->sum('quantity'));
            $products = Product::whereIn('id', $qtyByProduct->keys())->lockForUpdate()->get()->keyBy('id');

            $lines = [];
            $errors = [];
            foreach ($qtyByProduct as $productId => $qty) {
                $product = $products[$productId];
                if ($product->stock < $qty) {
                    $errors["items.$productId"] = __('Stok :name tidak cukup (sisa :stock).', ['name' => $product->name, 'stock' => $product->stock]);
                }
                $lines[] = ['product' => $product, 'quantity' => $qty, 'price' => (int) $product->price, 'total' => (int) $product->price * $qty];
            }
            if ($errors) {
                throw ValidationException::withMessages($errors);
            }

            $subtotal = array_sum(array_column($lines, 'total'));
            [$promo, $discount] = $this->resolvePromo($data, $subtotal, $lines);
            // Pajak dihitung server dari semua pajak yang berlaku; field 'tax' dari client diabaikan.
            $taxBase = max(0, $subtotal - $discount);
            $taxResult = Tax::calculate($taxBase);
            $tax = $taxResult['total'];
            $total = $taxBase + $tax;
            $paid = (int) $data['amount_paid'];

            if ($data['payment_method'] === 'cash' && $paid < $total) {
                throw ValidationException::withMessages(['amount_paid' => __('Uang dibayar kurang dari total :total.', ['total' => rupiah($total)])]);
            }
            if ($data['payment_method'] !== 'cash') {
                $paid = $total; // non-tunai: dibayar pas
            }

            $order = Order::create([
                'transaction_time' => $data['transaction_time'] ?? now(),
                'kasir_id' => $kasir->id,
                'cash_session_id' => $session->id,
                'promo_id' => $promo?->id,
                'payment_method' => $data['payment_method'],
                'status' => Order::STATUS_PAID,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'discount_amount' => $discount,
                'tax' => $tax,
                'total_price' => $total,
                'amount_paid' => $paid,
                'change_amount' => max(0, $paid - $total),
                'total_item' => array_sum(array_column($lines, 'quantity')),
                'customer_name' => $data['customer_name'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($taxResult['lines'] as $t) {
                $order->taxes()->attach($t['tax']->id, [
                    'name' => $t['tax']->name,
                    'type' => $t['tax']->type,
                    'value' => $t['tax']->value,
                    'amount' => $t['amount'],
                ]);
            }

            foreach ($lines as $line) {
                $order->orderItems()->create([
                    'product_id' => $line['product']->id,
                    'quantity' => $line['quantity'],
                    'total_price' => $line['total'],
                ]);
                $line['product']->decrement('stock', $line['quantity']);
            }

            return $order;
        });
    }

    /** @return array{0: ?Promo, 1: int} */
    private function resolvePromo(array $data, int $subtotal, array $lines): array
    {
        $promo = match (true) {
            ! empty($data['promo_code']) => Promo::byCode(trim($data['promo_code']))->first(),
            ! empty($data['promo_id']) => Promo::find($data['promo_id']),
            default => null,
        };

        if (! $promo) {
            if (! empty($data['promo_code'])) {
                throw ValidationException::withMessages(['promo_code' => __('Kode promo tidak ditemukan.')]);
            }

            return [null, 0];
        }
        if (! $promo->isLive()) {
            throw ValidationException::withMessages(['promo_code' => __('Promo tidak aktif atau sudah berakhir.')]);
        }
        if ($subtotal < $promo->min_subtotal) {
            throw ValidationException::withMessages(['promo_code' => __('Minimum belanja :min untuk promo ini.', ['min' => rupiah($promo->min_subtotal)])]);
        }

        $items = array_map(fn ($l) => ['product_id' => $l['product']->id, 'quantity' => $l['quantity'], 'price' => $l['price']], $lines);
        $discount = $promo->computeDiscount($subtotal, $items);

        return [$discount > 0 ? $promo : null, $discount];
    }
}
