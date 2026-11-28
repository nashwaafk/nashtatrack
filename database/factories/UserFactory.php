<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nik' => 'NST-'.fake()->unique()->numerify('9###'),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'username' => fake()->unique()->userName(),
            'phone' => '0812-0000-'.fake()->numerify('####'),
            'job_title' => 'Engineer',
            'department' => 'Infrastructure',
            'role' => 'engineer',
            'status' => 'Aktif',
            'joined_at' => now()->subYear()->toDateString(),
            'password' => 'Demo123!',
            'remember_token' => Str::random(10),
        ];
    }

    public function role(string $role): static
    {
        return $this->state(fn () => ['role' => $role]);
    }
}
