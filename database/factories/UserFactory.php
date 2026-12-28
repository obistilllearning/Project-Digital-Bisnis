<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /** Hash password di-cache supaya seeding cepat. */
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('rahasia12345'),
            'remember_token' => Str::random(10),
            'phone' => fake()->phoneNumber(),
            'roles' => 'kasir',
            'is_active' => true,
        ];
    }

    public function owner(): static
    {
        return $this->state(fn () => ['roles' => 'owner']);
    }

    public function admin(): static
    {
        return $this->state(fn () => ['roles' => 'admin']);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }
}
