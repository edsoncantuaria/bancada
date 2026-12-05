<?php

namespace Database\Factories;

use App\Models\Loja;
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

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'loja_id' => Loja::factory(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'papel' => User::PAPEL_DONO,
            'ativo' => true,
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

    public function dono(): static
    {
        return $this->state(fn (array $attributes) => ['papel' => User::PAPEL_DONO]);
    }

    public function atendente(): static
    {
        return $this->state(fn (array $attributes) => ['papel' => User::PAPEL_ATENDENTE]);
    }

    public function tecnico(): static
    {
        return $this->state(fn (array $attributes) => ['papel' => User::PAPEL_TECNICO]);
    }
}
