<?php

namespace App\Tenancy;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/** Batas jumlah data sesuai paket. Dipanggil dari event creating di model, jadi berlaku untuk web & API. */
class PlanLimit
{
    /** @param  'max_products'|'max_users'  $column */
    public static function check(Model $model, string $column, string $label): void
    {
        $plan = app(CurrentTenant::class)->get()?->plan;
        $max = $plan?->{$column};

        if ($max !== null && $model->newQuery()->count() >= $max) {
            throw ValidationException::withMessages([
                'name' => __('Paket :plan dibatasi maksimal :max :label. Upgrade paket untuk menambah lagi.', [
                    'plan' => $plan->name, 'max' => $max, 'label' => $label,
                ]),
            ]);
        }
    }
}
