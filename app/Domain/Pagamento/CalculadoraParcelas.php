<?php

namespace App\Domain\Pagamento;

use Carbon\CarbonInterface;
use InvalidArgumentException;

/**
 * Cálculo puro de planos de pagamento e parcelas (sem Eloquent).
 */
final class CalculadoraParcelas
{
    public const PLANO_A_VISTA = 'a_vista';

    public const PLANO_ENTRADA_50 = 'entrada_50';

    public const PLANO_PARCELADO = 'parcelado';

    /**
     * @return list<string>
     */
    public static function planos(): array
    {
        return [
            self::PLANO_A_VISTA,
            self::PLANO_ENTRADA_50,
            self::PLANO_PARCELADO,
        ];
    }

    public static function labelPlano(?string $plano): string
    {
        return match ($plano) {
            self::PLANO_A_VISTA => 'Paid in full',
            self::PLANO_ENTRADA_50 => '50% deposit + balance on handover',
            self::PLANO_PARCELADO => 'Interest-free instalments',
            default => 'Not set',
        };
    }

    /**
     * Gera as parcelas previstas cujo somatório fecha exatamente com $saldoCentavos.
     *
     * @return list<array{numero: int, total_parcelas: int, tipo: string, valor_centavos: int, vencimento: string}>
     */
    public static function gerar(
        int $saldoCentavos,
        string $plano,
        int $numParcelas,
        CarbonInterface $primeiroVencimento,
        ?CarbonInterface $dataRestante = null,
    ): array {
        if ($saldoCentavos <= 0) {
            throw new InvalidArgumentException('The amount to split must be greater than zero.');
        }

        if (! in_array($plano, self::planos(), true)) {
            throw new InvalidArgumentException('Invalid payment plan.');
        }

        if ($plano === self::PLANO_A_VISTA) {
            return [[
                'numero' => 1,
                'total_parcelas' => 1,
                'tipo' => 'a_vista',
                'valor_centavos' => $saldoCentavos,
                'vencimento' => $primeiroVencimento->toDateString(),
            ]];
        }

        if ($plano === self::PLANO_ENTRADA_50) {
            $entrada = intdiv($saldoCentavos, 2);
            $restante = $saldoCentavos - $entrada;

            if ($entrada === 0) {
                return [[
                    'numero' => 1,
                    'total_parcelas' => 1,
                    'tipo' => 'a_vista',
                    'valor_centavos' => $saldoCentavos,
                    'vencimento' => $primeiroVencimento->toDateString(),
                ]];
            }

            $vencRestante = ($dataRestante ?? $primeiroVencimento->copy()->addDays(7))->toDateString();

            return [
                [
                    'numero' => 1,
                    'total_parcelas' => 2,
                    'tipo' => 'entrada',
                    'valor_centavos' => $entrada,
                    'vencimento' => $primeiroVencimento->toDateString(),
                ],
                [
                    'numero' => 2,
                    'total_parcelas' => 2,
                    'tipo' => 'restante',
                    'valor_centavos' => $restante,
                    'vencimento' => $vencRestante,
                ],
            ];
        }

        // Parcelado em N vezes (2 a 12, sem juros, ajuste de centavos na última parcela)
        if ($numParcelas < 2 || $numParcelas > 12) {
            throw new InvalidArgumentException('The number of instalments must be between 2 and 12.');
        }

        $base = intdiv($saldoCentavos, $numParcelas);
        if ($base < 1) {
            throw new InvalidArgumentException('The balance is too small for that many instalments.');
        }

        $ultima = $saldoCentavos - ($base * ($numParcelas - 1));
        $parcelas = [];

        for ($i = 1; $i <= $numParcelas; $i++) {
            $parcelas[] = [
                'numero' => $i,
                'total_parcelas' => $numParcelas,
                'tipo' => 'parcela',
                'valor_centavos' => $i === $numParcelas ? $ultima : $base,
                'vencimento' => $primeiroVencimento->copy()->addMonthsNoOverflow($i - 1)->toDateString(),
            ];
        }

        return $parcelas;
    }
}
