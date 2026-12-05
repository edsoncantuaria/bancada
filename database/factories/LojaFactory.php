<?php

namespace Database\Factories;

use App\Models\Loja;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Loja>
 */
class LojaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nome' => fake()->company().' Assistência',
            'telefone_whatsapp' => '119'.fake()->numerify('########'),
            'endereco' => fake()->streetAddress(),
            'municipio' => fake()->city(),
            'uf' => 'SP',
            'termo_entrada_padrao' => 'Autorizo a avaliação técnica. O aparelho não retirado em 90 dias poderá ser descartado conforme lei local.',
            'garantia_padrao_dias' => 90,
            'validade_orcamento_dias' => 7,
        ];
    }
}
