<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product' => new ProductResource($this->whenLoaded('product')),
            'product_id' => $this->product_id,
            'quantity' => (int) $this->quantity,
            'price' => $this->quantity ? (int) round($this->total_price / $this->quantity) : 0,
            'total_price' => (int) $this->total_price,
        ];
    }
}
