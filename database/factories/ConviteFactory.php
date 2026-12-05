<?php

namespace Database\Factories;

use App\Models\Convite;
use App\Models\Loja;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Convite>
 */
class ConviteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'loja_id' => Loja::factory(),
            'nome' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'papel' => User::PAPEL_ATENDENTE,
            'token' => Str::random(48),
            'expira_em' => now()->addDays(2),
            'convidado_por' => User::factory(),
        ];
    }
}
