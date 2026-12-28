<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'price', 'max_products', 'max_users', 'can_export', 'sort_order'];

    protected $casts = [
        'price' => 'integer',
        'max_products' => 'integer',
        'max_users' => 'integer',
        'can_export' => 'boolean',
    ];

    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class);
    }

    public function isFree(): bool
    {
        return $this->price === 0;
    }

    /** @return list<string> daftar keunggulan untuk kartu harga */
    public function highlights(): array
    {
        return [
            $this->max_products ? __('Maksimal :n produk', ['n' => $this->max_products]) : __('Produk tanpa batas'),
            $this->max_users ? __('Maksimal :n pengguna', ['n' => $this->max_users]) : __('Pengguna tanpa batas'),
            $this->can_export ? __('Export laporan (Excel, CSV, PDF)') : __('Laporan di layar, tanpa export'),
        ];
    }
}
