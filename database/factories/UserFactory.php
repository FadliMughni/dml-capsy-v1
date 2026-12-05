<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 *
 * Peran disimpan di tabel user_roles; state bisa digabung, mis. ->marketing()->gudang().
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function withRoles(UserRole ...$roles): static
    {
        return $this->afterCreating(fn (User $user) => $user->assignRole(...$roles));
    }

    public function member(): static
    {
        return $this->withRoles(UserRole::Member);
    }

    public function marketing(): static
    {
        return $this->withRoles(UserRole::Marketing);
    }

    public function gudang(): static
    {
        return $this->withRoles(UserRole::Gudang);
    }
}
