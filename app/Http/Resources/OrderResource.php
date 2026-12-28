<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'transaction_time' => $this->transaction_time?->toIso8601String(),
            'kasir' => new UserResource($this->whenLoaded('kasir')),
            'kasir_id' => $this->kasir_id,
            'cash_session_id' => $this->cash_session_id,
            'promo_id' => $this->promo_id,
            'payment_method' => $this->payment_method,
            'payment_label' => $this->paymentLabel(),
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'subtotal' => (int) $this->subtotal,
            'discount' => (int) $this->discount,
            'discount_amount' => (int) $this->discount_amount,
            'tax' => (int) $this->tax,
            'taxes' => $this->whenLoaded('taxes', fn () => $this->taxes->map(fn ($t) => [
                'id' => $t->id,
                'name' => $t->pivot->name,
                'type' => $t->pivot->type,
                'value' => (int) $t->pivot->value,
                'amount' => (int) $t->pivot->amount,
            ])->values()),
            'total_price' => (int) $this->total_price,
            'amount_paid' => (int) $this->amount_paid,
            'change_amount' => (int) $this->change_amount,
            'total_item' => (int) $this->total_item,
            'customer_name' => $this->customer_name,
            'notes' => $this->notes,
            'refunded_at' => $this->refunded_at?->toIso8601String(),
            'refund_reason' => $this->refund_reason,
            'refund_amount' => (int) $this->refund_amount,
            'order_items' => OrderItemResource::collection($this->whenLoaded('orderItems')),
        ];
    }
}
