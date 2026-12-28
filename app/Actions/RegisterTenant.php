<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\CurrentTenant;
use Illuminate\Support\Facades\DB;

/** Daftarkan cafe baru: tenant + akun owner + kategori awal (dipakai form web & API). */
class RegisterTenant
{
    private const DEFAULT_CATEGORIES = [
        ['name' => 'Makanan', 'icon' => 'cube', 'color' => '#F59E0B'],
        ['name' => 'Minuman', 'icon' => 'coffee', 'color' => '#3B82F6'],
        ['name' => 'Snack', 'icon' => 'gift', 'color' => '#10B981'],
    ];

    public function __construct(private CurrentTenant $current) {}

    /** @param  array{store_name:string, phone?:?string, address?:?string, plan:string, name:string, email:string, password:string}  $data */
    public function __invoke(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $plan = Plan::where('slug', $data['plan'])->firstOrFail();

            $tenant = new Tenant([
                'name' => $data['store_name'],
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
            ]);
            $tenant->plan()->associate($plan);
            $tenant->trial_ends_at = $plan->isFree() ? null : now()->addDays(Tenant::TRIAL_DAYS);
            $tenant->save();

            return $this->current->run($tenant, function () use ($data) {
                foreach (self::DEFAULT_CATEGORIES as $i => $category) {
                    Category::create($category + ['sort_order' => $i]);
                }

                return User::create([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'password' => $data['password'],
                    'phone' => $data['phone'] ?? null,
                    'roles' => UserRole::Owner->value,
                ]);
            });
        });
    }
}
