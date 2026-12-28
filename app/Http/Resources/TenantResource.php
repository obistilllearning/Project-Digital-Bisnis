<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TenantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'address' => $this->address,
            'status' => $this->status(), // suspended|free|trial|active|expired
            'subscription_active' => $this->subscriptionActive(),
            'active_until' => $this->activeUntil()?->toIso8601String(),
            'plan' => [
                'name' => $this->plan->name,
                'slug' => $this->plan->slug,
                'max_products' => $this->plan->max_products,
                'max_users' => $this->plan->max_users,
                'can_export' => $this->plan->can_export,
            ],
        ];
    }
}
