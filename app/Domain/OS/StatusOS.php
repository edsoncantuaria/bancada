<?php

namespace App\Domain\OS;

use InvalidArgumentException;

/**
 * Máquina de estados da ordem de serviço. Classe de domínio pura (sem Eloquent).
 */
final class StatusOS
{
    public const RECEBIDO = 'recebido';

    public const EM_DIAGNOSTICO = 'em_diagnostico';

    public const AGUARDANDO_APROVACAO = 'aguardando_aprovacao';

    public const APROVADO = 'aprovado';

    public const EM_CONSERTO = 'em_conserto';

    public const PRONTO = 'pronto';

    public const ENTREGUE = 'entregue';

    public const RECUSADO = 'recusado';

    public const CANCELADO = 'cancelado';

    /**
     * @return list<string>
     */
    public static function todos(): array
    {
        return [
            self::RECEBIDO,
            self::EM_DIAGNOSTICO,
            self::AGUARDANDO_APROVACAO,
            self::APROVADO,
            self::EM_CONSERTO,
            self::PRONTO,
            self::ENTREGUE,
            self::RECUSADO,
            self::CANCELADO,
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    public static function transicoes(): array
    {
        return [
            self::RECEBIDO => [self::EM_DIAGNOSTICO, self::CANCELADO],
            self::EM_DIAGNOSTICO => [self::AGUARDANDO_APROVACAO, self::CANCELADO],
            self::AGUARDANDO_APROVACAO => [self::APROVADO, self::RECUSADO, self::CANCELADO],
            self::APROVADO => [self::EM_CONSERTO, self::CANCELADO],
            self::EM_CONSERTO => [self::PRONTO, self::CANCELADO],
            self::PRONTO => [self::ENTREGUE, self::CANCELADO],
            self::RECUSADO => [self::PRONTO, self::CANCELADO],
            self::ENTREGUE => [],
            self::CANCELADO => [],
        ];
    }

    public static function podeTransicionar(string $de, string $para): bool
    {
        self::garantirStatusValido($de);
        self::garantirStatusValido($para);

        return in_array($para, self::transicoes()[$de], true);
    }

    public static function exigeMotivo(string $para): bool
    {
        return $para === self::CANCELADO;
    }

    public static function label(string $status): string
    {
        return match ($status) {
            self::RECEBIDO => 'Recebido',
            self::EM_DIAGNOSTICO => 'Em diagnóstico',
            self::AGUARDANDO_APROVACAO => 'Aguardando aprovação',
            self::APROVADO => 'Aprovado',
            self::EM_CONSERTO => 'Em conserto',
            self::PRONTO => 'Pronto',
            self::ENTREGUE => 'Entregue',
            self::RECUSADO => 'Recusado',
            self::CANCELADO => 'Cancelado',
            default => throw new InvalidArgumentException("Status de OS inválido: {$status}"),
        };
    }

    /**
     * Etapas exibidas no quadro (ordem do fluxo). Recusado/cancelado ficam fora das colunas principais.
     *
     * @return list<string>
     */
    public static function colunasQuadro(): array
    {
        return [
            self::RECEBIDO,
            self::EM_DIAGNOSTICO,
            self::AGUARDANDO_APROVACAO,
            self::APROVADO,
            self::EM_CONSERTO,
            self::PRONTO,
            self::ENTREGUE,
        ];
    }

    public static function labelCurta(string $status): string
    {
        return match ($status) {
            self::RECEBIDO => 'Recebido',
            self::EM_DIAGNOSTICO => 'Diagnóstico',
            self::AGUARDANDO_APROVACAO => 'Aprovação',
            self::APROVADO => 'Aprovado',
            self::EM_CONSERTO => 'Conserto',
            self::PRONTO => 'Pronto',
            self::ENTREGUE => 'Entregue',
            self::RECUSADO => 'Recusado',
            self::CANCELADO => 'Cancelado',
            default => throw new InvalidArgumentException("Status de OS inválido: {$status}"),
        };
    }

    public static function numero(string $status): string
    {
        return match ($status) {
            self::RECEBIDO => '01',
            self::EM_DIAGNOSTICO => '02',
            self::AGUARDANDO_APROVACAO => '03',
            self::APROVADO => '04',
            self::EM_CONSERTO => '05',
            self::PRONTO => '06',
            self::ENTREGUE => '07',
            default => 'XX',
        };
    }

    public static function descricaoPublica(string $status): string
    {
        return match ($status) {
            self::RECEBIDO => 'Aparelho conferido no balcão com checklist de entrada.',
            self::EM_DIAGNOSTICO => 'Técnico avaliando o defeito na bancada.',
            self::AGUARDANDO_APROVACAO => 'Orçamento pronto, aguardando sua aprovação.',
            self::APROVADO => 'Orçamento aprovado; preparando início do conserto.',
            self::EM_CONSERTO => 'Reparo em execução na bancada técnica.',
            self::PRONTO => 'Testes finais concluídos; aparelho pronto para retirada.',
            self::ENTREGUE => 'Aparelho entregue com termo de garantia.',
            self::RECUSADO => 'Orçamento recusado; aguardando retirada do aparelho.',
            self::CANCELADO => 'Ordem de serviço cancelada.',
            default => '',
        };
    }

    public static function cor(string $status): string
    {
        return match ($status) {
            self::RECEBIDO => '#6B6560',
            self::EM_DIAGNOSTICO => '#5B6470',
            self::AGUARDANDO_APROVACAO => '#B42318',
            self::APROVADO => '#3D3935',
            self::EM_CONSERTO => '#B42318',
            self::PRONTO => '#1B1A18',
            self::ENTREGUE => '#6B6560',
            self::RECUSADO, self::CANCELADO => '#6B6560',
            default => '#6B6560',
        };
    }

    private static function garantirStatusValido(string $status): void
    {
        if (! in_array($status, self::todos(), true)) {
            throw new InvalidArgumentException("Status de OS inválido: {$status}");
        }
    }
}
