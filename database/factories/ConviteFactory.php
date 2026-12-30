<?php

namespace Database\Factories;

use App\Models\Convite;
use App\Models\Loja;
use App\Models\User;
use App\Support\LinkAssinado;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Convite>
 */
class ConviteFactory extends Factory
{
    public function definition(): array
    {
        $token = LinkAssinado::gerar(LinkAssinado::CONVITE);

        return [
            'loja_id' => Loja::factory(),
            'nome' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'papel' => User::PAPEL_ATENDENTE,
            'token' => LinkAssinado::hash($token),
            'token_cifrado' => $token,
            'expira_em' => now()->addDays(2),
            'convidado_por' => User::factory(),
        ];
    }
}
