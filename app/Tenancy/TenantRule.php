<?php

namespace App\Tenancy;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;

/**
 * Rule unique/exists bawaan Laravel tidak lewat Eloquent, jadi tidak terkena TenantScope.
 * Pakai kelas ini untuk semua tabel milik cafe.
 */
class TenantRule
{
    public static function unique(string $table, string $column): Unique
    {
        return Rule::unique($table, $column)->where('tenant_id', app(CurrentTenant::class)->id());
    }

    public static function exists(string $table, string $column = 'id'): Exists
    {
        return Rule::exists($table, $column)->where('tenant_id', app(CurrentTenant::class)->id());
    }
}
