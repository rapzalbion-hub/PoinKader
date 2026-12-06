<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('Password123!'),
            'role' => UserRole::Anggota,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function adminUtama(): static
    {
        return $this->state(fn () => ['role' => UserRole::AdminUtama]);
    }

    public function pengurus(): static
    {
        return $this->state(fn () => ['role' => UserRole::Pengurus]);
    }

    public function anggota(): static
    {
        return $this->state(fn () => ['role' => UserRole::Anggota]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
