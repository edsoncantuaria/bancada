<?php

namespace Database\Factories;

use App\Models\Aparelho;
use App\Models\OrdemServico;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Aparelho>
 */
class AparelhoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'ordem_servico_id' => OrdemServico::factory(),
            'tipo' => 'Celular',
            'marca' => 'Samsung',
            'modelo' => 'Galaxy A54',
            'cor' => 'Preto',
        ];
    }
}
