<?php

namespace App\Domain\Pagamento;

/**
 * Parser e formatador de valores monetários em centavos (BRL).
 */
final class Moeda
{
    public static function paraCentavos(string $valor): ?int
    {
        $limpo = trim(str_replace(['R$', ' ', "\u{00A0}"], '', $valor));
        if ($limpo === '') {
            return null;
        }

        if (preg_match('/^\d{1,3}(\.\d{3})*,\d{2}$/', $limpo) === 1) {
            $limpo = str_replace(['.', ','], ['', '.'], $limpo);
        } elseif (preg_match('/^\d+,\d{1,2}$/', $limpo) === 1) {
            $limpo = str_replace(',', '.', $limpo);
        } elseif (preg_match('/^\d+(\.\d{1,2})?$/', $limpo) !== 1) {
            return null;
        }

        return (int) round(((float) $limpo) * 100);
    }

    public static function formatar(int $centavos): string
    {
        return 'R$ '.number_format($centavos / 100, 2, ',', '.');
    }

    public static function formatarInput(int $centavos): string
    {
        return number_format($centavos / 100, 2, ',', '.');
    }
}
