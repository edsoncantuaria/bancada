<?php

namespace App\Support;

final class Formato
{
    public static function telefone(?string $valor): string
    {
        $digitos = (string) preg_replace('/\D/', '', (string) $valor);

        return preg_match('/^(\d{2})(\d{4,5})(\d{4})$/', $digitos, $p) === 1
            ? "({$p[1]}) {$p[2]}-{$p[3]}"
            : (string) $valor;
    }
}
