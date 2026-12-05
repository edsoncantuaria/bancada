<?php

namespace Database\Factories;

use App\Models\OrdemServico;
use App\Models\VersaoOrcamento;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VersaoOrcamento>
 */
class VersaoOrcamentoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'ordem_servico_id' => OrdemServico::factory(),
            'numero_versao' => 1,
            'status' => VersaoOrcamento::STATUS_RASCUNHO,
            'subtotal_centavos' => 0,
            'desconto_tipo' => null,
            'desconto_valor' => 0,
            'total_centavos' => 0,
            'garantia_dias' => 90,
        ];
    }
}
