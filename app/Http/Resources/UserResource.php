<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'roles' => $this->roles,
            'avatar_url' => $this->avatar_url,
            'tenant_id' => $this->tenant_id,
            // Hanya untuk akun yang sedang login (login/me/register), bukan daftar kasir di pesanan.
            'tenant' => $this->when($request->is('api/login', 'api/register', 'api/me', 'api/user'), fn () => new TenantResource($this->tenant)),
        ];
    }
}
