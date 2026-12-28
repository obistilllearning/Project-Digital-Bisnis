<?php

namespace App\Tenancy;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/** Menambahkan WHERE tenant_id = ... ke setiap query Eloquent. */
class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $current = app(CurrentTenant::class);

        if ($current->isAll()) {
            return;
        }

        if ($current->id()) {
            $builder->where($model->qualifyColumn('tenant_id'), $current->id());

            return;
        }

        // Login & reset password mencari user sebelum tenant-nya diketahui, jadi User dikecualikan.
        if (! $model instanceof User) {
            $builder->whereRaw('1 = 0');
        }
    }
}
