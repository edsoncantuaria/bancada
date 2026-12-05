<?php

namespace Database\Factories;

use App\Models\ItemOrcamento;
use App\Models\VersaoOrcamento;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ItemOrcamento>
 */
class ItemOrcamentoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'versao_orcamento_id' => VersaoOrcamento::factory(),
            'tipo' => 'servico',
            'descricao' => 'Troca de tela',
            'quantidade' => 1,
            'valor_unitario_centavos' => 15000,
            'custo_centavos' => 8000,
        ];
    }
}
