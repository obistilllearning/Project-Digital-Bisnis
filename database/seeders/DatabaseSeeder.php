<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\CurrentTenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Data demo hanya untuk satu cafe; semuanya dibuat di dalam konteks tenant itu.
        $tenant = new Tenant(['name' => 'Kasivo Cafe', 'phone' => '081234567890', 'address' => 'Jl. Contoh No. 1, Jakarta']);
        $tenant->plan()->associate(Plan::where('slug', 'pro')->firstOrFail());
        $tenant->trial_ends_at = now()->addDays(Tenant::TRIAL_DAYS);
        $tenant->save();

        app(CurrentTenant::class)->run($tenant, fn () => $this->seedTenant());
    }

    private function seedTenant(): void
    {
        // 1 Owner siap login
        User::factory()->owner()->create([
            'name' => 'Kasivo',
            'email' => 'owner@kasivo.com',
            'password' => Hash::make('12345678'),
        ]);

        // 2 Admin + 5 Kasir
        User::factory()->admin()->count(2)->create();
        User::factory()->count(5)->create(); // default 'kasir'

        $this->call([
            CategorySeeder::class,
            ProductSeeder::class,
        ]);

        // Order historis hanya untuk development/testing (jangan di production).
        if (app()->environment('local', 'testing')) {
            $this->call(OrderSeeder::class);
        }
    }
}
