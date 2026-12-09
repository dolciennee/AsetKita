<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password123'),
            'identity_number' => (string) fake()->unique()->numerify('2223#####'),
            'role' => 'peminjam',
            'user_type' => 'siswa',
            'unit' => 'XI RPL 1',
            'remember_token' => Str::random(10),
        ];
    }

    public function staff(string $role = 'tu'): static
    {
        return $this->state(fn () => [
            'role' => $role,
            'user_type' => $role === 'sarpras' ? 'guru' : 'staf',
            'unit' => 'Ruang TU',
        ]);
    }

    public function standby(): static
    {
        return $this->state(fn () => [
            'name' => 'Laptop Stand By',
            'role' => 'standby',
            'user_type' => 'staf',
            'unit' => 'Ruang TU',
            'identity_number' => null,
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
