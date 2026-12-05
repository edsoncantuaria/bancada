<?php

namespace Database\Factories;

use App\Domain\OS\StatusOS;
use App\Models\Cliente;
use App\Models\Loja;
use App\Models\OrdemServico;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrdemServico>
 */
class OrdemServicoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'loja_id' => Loja::factory(),
            'cliente_id' => function (array $attributes) {
                return Cliente::factory()->state(['loja_id' => $attributes['loja_id']]);
            },
            'numero' => fake()->unique()->numberBetween(1, 9999),
            'status' => StatusOS::RECEBIDO,
            'prioridade' => 'normal',
            'defeito_relatado' => 'Não liga após queda.',
            'checklist_estado' => ['tela_trincada' => false, 'riscos' => true, 'oxidacao' => false, 'nao_liga' => true],
            'informou_senha' => false,
        ];
    }
}
