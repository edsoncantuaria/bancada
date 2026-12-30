<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Token de link público assinado com HMAC-SHA256 (chave da aplicação).
 * O banco guarda só o SHA-256 do token (busca) e uma cópia cifrada (recópia pela equipe).
 */
final class LinkAssinado
{
    public const ORCAMENTO = 'orcamento';

    public const ACOMPANHAMENTO = 'acompanhamento';

    public const CONVITE = 'convite';

    public static function gerar(string $tipo): string
    {
        $aleatorio = Str::random(40);

        return $aleatorio.'-'.self::assinar($tipo, $aleatorio);
    }

    public static function valido(string $tipo, string $token): bool
    {
        $partes = explode('-', $token);

        return count($partes) === 2 && hash_equals(self::assinar($tipo, $partes[0]), $partes[1]);
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    private static function assinar(string $tipo, string $aleatorio): string
    {
        return hash_hmac('sha256', $tipo.'|'.$aleatorio, (string) config('app.key'));
    }
}
