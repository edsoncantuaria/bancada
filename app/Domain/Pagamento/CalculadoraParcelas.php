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
            self::PLANO_A_VISTA => 'À vista',
            self::PLANO_ENTRADA_50 => 'Entrada 50% + restante na entrega',
            self::PLANO_PARCELADO => 'Parcelado sem juros',
            default => 'Não definido',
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
            throw new InvalidArgumentException('O valor a parcelar deve ser maior que zero.');
        }

        if (! in_array($plano, self::planos(), true)) {
            throw new InvalidArgumentException("Plano de pagamento inválido: {$plano}");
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
            throw new InvalidArgumentException('O número de parcelas deve ser entre 2 e 12.');
        }

        $base = intdiv($saldoCentavos, $numParcelas);
        if ($base < 1) {
            throw new InvalidArgumentException('O saldo é pequeno demais para essa quantidade de parcelas.');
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
