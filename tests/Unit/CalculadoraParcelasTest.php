<?php

namespace Tests\Unit;

use App\Domain\Pagamento\CalculadoraParcelas;
use App\Domain\Pagamento\Moeda;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class CalculadoraParcelasTest extends TestCase
{
    public function test_a_vista_gera_uma_parcela_com_o_total(): void
    {
        $p = CalculadoraParcelas::gerar(19000, CalculadoraParcelas::PLANO_A_VISTA, 0, Carbon::parse('2026-12-10'));

        $this->assertCount(1, $p);
        $this->assertSame(19000, $p[0]['valor_centavos']);
    }

    public function test_entrada_50_fecha_com_total_mesmo_em_valor_impar(): void
    {
        $p = CalculadoraParcelas::gerar(10001, CalculadoraParcelas::PLANO_ENTRADA_50, 0, Carbon::parse('2026-12-10'), Carbon::parse('2026-12-20'));

        $this->assertSame([5000, 5001], array_column($p, 'valor_centavos'));
        $this->assertSame(['entrada', 'restante'], array_column($p, 'tipo'));
        $this->assertSame('2026-12-20', $p[1]['vencimento']);
    }

    public function test_parcelado_soma_fecha_e_centavos_vao_para_a_ultima(): void
    {
        foreach ([2, 3, 7, 12] as $n) {
            $p = CalculadoraParcelas::gerar(10000, CalculadoraParcelas::PLANO_PARCELADO, $n, Carbon::parse('2026-01-31'));
            $this->assertCount($n, $p);
            $this->assertSame(10000, array_sum(array_column($p, 'valor_centavos')), "n={$n}");
        }

        $p = CalculadoraParcelas::gerar(10000, CalculadoraParcelas::PLANO_PARCELADO, 3, Carbon::parse('2026-01-31'));
        $this->assertSame([3333, 3333, 3334], array_column($p, 'valor_centavos'));
        $this->assertSame(['2026-01-31', '2026-02-28', '2026-03-31'], array_column($p, 'vencimento'));
    }

    public function test_parcelas_fora_de_2_a_12_sao_rejeitadas(): void
    {
        $this->expectException(InvalidArgumentException::class);
        CalculadoraParcelas::gerar(10000, CalculadoraParcelas::PLANO_PARCELADO, 13, Carbon::parse('2026-01-01'));
    }

    public function test_moeda_converte_formatos_brasileiros(): void
    {
        $this->assertSame(123456, Moeda::paraCentavos('1.234,56'));
        $this->assertSame(15000, Moeda::paraCentavos('150,00'));
        $this->assertSame(15050, Moeda::paraCentavos('150.50'));
        $this->assertNull(Moeda::paraCentavos('abc'));
        $this->assertSame('R$ 1.234,56', Moeda::formatar(123456));
    }
}
