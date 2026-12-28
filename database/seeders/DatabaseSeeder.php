<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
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
