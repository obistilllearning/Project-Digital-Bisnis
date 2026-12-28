<?php

namespace App\Actions;

use App\Models\CashSession;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Refund penuh sebuah order lunas (dipakai web & API). */
class RefundOrder
{
    public function __invoke(Order $order, User $by, string $reason, ?string $note = null): Order
    {
        return DB::transaction(function () use ($order, $by, $reason, $note) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($order->status !== Order::STATUS_PAID) {
                throw ValidationException::withMessages(['reason' => __('Hanya pesanan lunas yang bisa di-refund.')]);
            }

            $order->update([
                'status' => Order::STATUS_REFUNDED,
                'refunded_at' => now(),
                'refund_reason' => $reason,
                'refund_note' => $note,
                'refund_amount' => $order->total_price,
                'refunded_by_user_id' => $by->id,
            ]);

            // Kembalikan stok.
            foreach ($order->orderItems()->with('product')->get() as $item) {
                $item->product?->increment('stock', $item->quantity);
            }

            // Catatan kas: order tunai yang di-refund tidak lagi dihitung di cashRevenue()
            // (status bukan paid), jadi expected shift otomatis turun. Tidak perlu menambah
            // cash_out — kalau ditambah, refund akan terhitung dua kali. Shift yang sudah
            // ditutup tidak diubah: refund setelah tutup shift tercatat di catatan order.
            if ($order->cash_session_id && $order->payment_method === 'cash') {
                $session = CashSession::find($order->cash_session_id);
                if ($session && ! $session->is_open) {
                    $order->update(['refund_note' => trim(($note ? $note.' ' : '').__('[Refund setelah shift ditutup]'))]);
                }
            }

            return $order->fresh();
        });
    }
}
