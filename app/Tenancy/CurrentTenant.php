<?php

namespace App\Tenancy;

use App\Models\Tenant;

/**
 * Menyimpan "sekarang sedang bekerja untuk cafe yang mana".
 *
 * Tiga keadaan:
 *  - tenant diisi : query otomatis dibatasi ke tenant itu (request user cafe).
 *  - semua tenant : tanpa batas (hanya panel super admin).
 *  - kosong       : data cafe tidak bisa dibaca sama sekali. Kalau ada kode yang lupa
 *                   menetapkan tenant, hasilnya kosong, bukan data milik cafe lain.
 */
class CurrentTenant
{
    private ?Tenant $tenant = null;

    private bool $all = false;

    public function get(): ?Tenant
    {
        return $this->tenant;
    }

    public function id(): ?int
    {
        return $this->tenant?->id;
    }

    public function isAll(): bool
    {
        return $this->all;
    }

    /** Jalankan $callback sebagai $tenant, lalu kembalikan keadaan semula. */
    public function run(Tenant $tenant, callable $callback): mixed
    {
        return $this->swap($tenant, false, $callback);
    }

    /** Jalankan $callback lintas tenant. Khusus super admin. */
    public function runForAll(callable $callback): mixed
    {
        return $this->swap(null, true, $callback);
    }

    private function swap(?Tenant $tenant, bool $all, callable $callback): mixed
    {
        [$oldTenant, $oldAll] = [$this->tenant, $this->all];
        [$this->tenant, $this->all] = [$tenant, $all];

        try {
            return $callback();
        } finally {
            [$this->tenant, $this->all] = [$oldTenant, $oldAll];
        }
    }
}
