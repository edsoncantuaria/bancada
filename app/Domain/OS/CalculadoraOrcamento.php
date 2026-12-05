<?php

namespace App\Domain\OS;

use InvalidArgumentException;

final class CalculadoraOrcamento
{
    /**
     * @param  list<array{quantidade: int, valor_unitario_centavos: int}>  $itens
     * @return array{subtotal_centavos: int, desconto_centavos: int, total_centavos: int}
     */
    public static function calcular(array $itens, ?string $descontoTipo, int $descontoValor): array
    {
        $subtotal = 0;
        foreach ($itens as $item) {
            $quantidade = (int) $item['quantidade'];
            $valor = (int) $item['valor_unitario_centavos'];
            if ($quantidade < 1 || $valor < 0) {
                throw new InvalidArgumentException('Item de orçamento inválido.');
            }
            $subtotal += $quantidade * $valor;
        }

        $descontoCentavos = self::calcularDesconto($subtotal, $descontoTipo, $descontoValor);
        $total = max(0, $subtotal - $descontoCentavos);

        return [
            'subtotal_centavos' => $subtotal,
            'desconto_centavos' => $descontoCentavos,
            'total_centavos' => $total,
        ];
    }

    public static function calcularDesconto(int $subtotalCentavos, ?string $descontoTipo, int $descontoValor): int
    {
        if ($descontoTipo === null || $descontoValor === 0) {
            return 0;
        }

        if ($descontoValor < 0) {
            throw new InvalidArgumentException('O desconto não pode ser negativo.');
        }

        return match ($descontoTipo) {
            'valor' => min($descontoValor, $subtotalCentavos),
            'percentual' => (int) min($subtotalCentavos, (int) round($subtotalCentavos * $descontoValor / 100)),
            default => throw new InvalidArgumentException('Tipo de desconto inválido.'),
        };
    }
}
