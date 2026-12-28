<?php

namespace App\Tenancy;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Pasang di setiap model yang datanya milik satu cafe. */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function (Model $model) {
            // tenant_id selalu dari server, tidak pernah dari input request.
            if ($id = app(CurrentTenant::class)->id()) {
                $model->tenant_id = $id;
            }
            if (! $model->tenant_id && ! $model instanceof User) {
                throw new LogicException(class_basename($model).' dibuat tanpa tenant. Gunakan CurrentTenant::run().');
            }
        });

        static::updating(function (Model $model) {
            if ($model->isDirty('tenant_id')) {
                throw new LogicException('Data tidak boleh dipindahkan ke tenant lain.');
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
