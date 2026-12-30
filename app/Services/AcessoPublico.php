<?php

namespace App\Services;

use App\Models\OrdemServico;
use App\Support\LinkAssinado;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Porta de entrada das páginas abertas por link: qual dado confirma o cliente,
 * limite de tentativas e a confirmação de 30 minutos presa ao link.
 */
class AcessoPublico
{
    public const MINUTOS_CONFIRMADO = 30;

    private const JANELA_SEGUNDOS = 900;

    private const POR_LINK = 5;

    private const POR_IP = 20;

    /**
     * @return array{tipo: 'whatsapp'|'documento'|'pin', esperado: string}
     */
    public function desafio(OrdemServico $os): array
    {
        foreach (['whatsapp' => $os->cliente->whatsapp, 'documento' => $os->cliente->cpf_cnpj] as $tipo => $valor) {
            $digitos = (string) preg_replace('/\D/', '', (string) $valor);
            if (strlen($digitos) >= 4) {
                return ['tipo' => $tipo, 'esperado' => substr($digitos, -4)];
            }
        }

        return ['tipo' => 'pin', 'esperado' => $os->pinConfirmacao()];
    }

    /** Conta a tentativa; false quando o link ou o IP já estouraram a janela. */
    public function registrarTentativa(string $token, string $ip): bool
    {
        $limites = ['link:'.LinkAssinado::hash($token) => self::POR_LINK, 'link-ip:'.$ip => self::POR_IP];

        foreach ($limites as $chave => $maximo) {
            if (RateLimiter::tooManyAttempts($chave, $maximo)) {
                return false;
            }
        }
        foreach (array_keys($limites) as $chave) {
            RateLimiter::hit($chave, self::JANELA_SEGUNDOS);
        }

        return true;
    }

    public function confere(string $esperado, string $informado): bool
    {
        return hash_equals(mb_strtolower($esperado), mb_strtolower(trim($informado)));
    }

    public function confirmar(string $token): void
    {
        session()->put($this->chave($token), now()->addMinutes(self::MINUTOS_CONFIRMADO)->getTimestamp());
    }

    public function confirmado(string $token): bool
    {
        return (int) session()->get($this->chave($token), 0) > now()->getTimestamp();
    }

    private function chave(string $token): string
    {
        return 'link_confirmado.'.LinkAssinado::hash($token);
    }
}
