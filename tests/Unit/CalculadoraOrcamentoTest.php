<?php

namespace Tests\Unit;

use App\Domain\OS\CalculadoraOrcamento;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class CalculadoraOrcamentoTest extends TestCase
{
    public function test_calcula_subtotal_e_total_sem_desconto(): void
    {
        $resultado = CalculadoraOrcamento::calcular([
            ['quantidade' => 1, 'valor_unitario_centavos' => 15000],
            ['quantidade' => 2, 'valor_unitario_centavos' => 3500],
        ], null, 0);

        $this->assertSame(22000, $resultado['subtotal_centavos']);
        $this->assertSame(0, $resultado['desconto_centavos']);
        $this->assertSame(22000, $resultado['total_centavos']);
    }

    public function test_calcula_desconto_por_valor(): void
    {
        $resultado = CalculadoraOrcamento::calcular([
            ['quantidade' => 1, 'valor_unitario_centavos' => 20000],
        ], 'valor', 2500);

        $this->assertSame(20000, $resultado['subtotal_centavos']);
        $this->assertSame(2500, $resultado['desconto_centavos']);
        $this->assertSame(17500, $resultado['total_centavos']);
    }

    public function test_calcula_desconto_percentual_com_arredondamento(): void
    {
        $resultado = CalculadoraOrcamento::calcular([
            ['quantidade' => 1, 'valor_unitario_centavos' => 9999],
        ], 'percentual', 10);

        $this->assertSame(9999, $resultado['subtotal_centavos']);
        $this->assertSame(1000, $resultado['desconto_centavos']); // 999.9 arredonda para 1000
        $this->assertSame(8999, $resultado['total_centavos']);
    }

    public function test_desconto_nao_pode_ultrapassar_subtotal(): void
    {
        $resultado = CalculadoraOrcamento::calcular([
            ['quantidade' => 1, 'valor_unitario_centavos' => 5000],
        ], 'valor', 99999);

        $this->assertSame(0, $resultado['total_centavos']);
        $this->assertSame(5000, $resultado['desconto_centavos']);
    }

    public function test_percentual_100_zera_total(): void
    {
        $resultado = CalculadoraOrcamento::calcular([
            ['quantidade' => 2, 'valor_unitario_centavos' => 10000],
        ], 'percentual', 100);

        $this->assertSame(0, $resultado['total_centavos']);
    }

    public function test_rejeita_tipo_de_desconto_invalido(): void
    {
        $this->expectException(InvalidArgumentException::class);
        CalculadoraOrcamento::calcular([
            ['quantidade' => 1, 'valor_unitario_centavos' => 1000],
        ], 'cupom', 10);
    }

    public function test_rejeita_desconto_negativo(): void
    {
        $this->expectException(InvalidArgumentException::class);
        CalculadoraOrcamento::calcular([
            ['quantidade' => 1, 'valor_unitario_centavos' => 1000],
        ], 'valor', -1);
    }
}
