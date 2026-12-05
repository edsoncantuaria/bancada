<?php

namespace Tests\Unit;

use App\Domain\OS\StatusOS;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class StatusOSTest extends TestCase
{
    public static function transicoesValidas(): array
    {
        return [
            [StatusOS::RECEBIDO, StatusOS::EM_DIAGNOSTICO],
            [StatusOS::RECEBIDO, StatusOS::CANCELADO],
            [StatusOS::EM_DIAGNOSTICO, StatusOS::AGUARDANDO_APROVACAO],
            [StatusOS::EM_DIAGNOSTICO, StatusOS::CANCELADO],
            [StatusOS::AGUARDANDO_APROVACAO, StatusOS::APROVADO],
            [StatusOS::AGUARDANDO_APROVACAO, StatusOS::RECUSADO],
            [StatusOS::AGUARDANDO_APROVACAO, StatusOS::CANCELADO],
            [StatusOS::APROVADO, StatusOS::EM_CONSERTO],
            [StatusOS::APROVADO, StatusOS::CANCELADO],
            [StatusOS::EM_CONSERTO, StatusOS::PRONTO],
            [StatusOS::EM_CONSERTO, StatusOS::CANCELADO],
            [StatusOS::PRONTO, StatusOS::ENTREGUE],
            [StatusOS::PRONTO, StatusOS::CANCELADO],
            [StatusOS::RECUSADO, StatusOS::PRONTO],
            [StatusOS::RECUSADO, StatusOS::CANCELADO],
        ];
    }

    #[DataProvider('transicoesValidas')]
    public function test_transicoes_validas(string $de, string $para): void
    {
        $this->assertTrue(StatusOS::podeTransicionar($de, $para));
    }

    public static function transicoesInvalidas(): array
    {
        return [
            [StatusOS::RECEBIDO, StatusOS::AGUARDANDO_APROVACAO],
            [StatusOS::RECEBIDO, StatusOS::APROVADO],
            [StatusOS::RECEBIDO, StatusOS::EM_CONSERTO],
            [StatusOS::RECEBIDO, StatusOS::PRONTO],
            [StatusOS::RECEBIDO, StatusOS::ENTREGUE],
            [StatusOS::RECEBIDO, StatusOS::RECUSADO],
            [StatusOS::EM_DIAGNOSTICO, StatusOS::RECEBIDO],
            [StatusOS::EM_DIAGNOSTICO, StatusOS::APROVADO],
            [StatusOS::EM_DIAGNOSTICO, StatusOS::PRONTO],
            [StatusOS::AGUARDANDO_APROVACAO, StatusOS::EM_CONSERTO],
            [StatusOS::AGUARDANDO_APROVACAO, StatusOS::ENTREGUE],
            [StatusOS::APROVADO, StatusOS::RECEBIDO],
            [StatusOS::APROVADO, StatusOS::ENTREGUE],
            [StatusOS::EM_CONSERTO, StatusOS::ENTREGUE],
            [StatusOS::EM_CONSERTO, StatusOS::RECEBIDO],
            [StatusOS::PRONTO, StatusOS::EM_CONSERTO],
            [StatusOS::PRONTO, StatusOS::RECEBIDO],
            [StatusOS::ENTREGUE, StatusOS::CANCELADO],
            [StatusOS::ENTREGUE, StatusOS::PRONTO],
            [StatusOS::ENTREGUE, StatusOS::RECEBIDO],
            [StatusOS::CANCELADO, StatusOS::RECEBIDO],
            [StatusOS::CANCELADO, StatusOS::PRONTO],
            [StatusOS::RECUSADO, StatusOS::ENTREGUE],
            [StatusOS::RECUSADO, StatusOS::APROVADO],
            [StatusOS::RECUSADO, StatusOS::EM_CONSERTO],
        ];
    }

    #[DataProvider('transicoesInvalidas')]
    public function test_transicoes_invalidas(string $de, string $para): void
    {
        $this->assertFalse(StatusOS::podeTransicionar($de, $para));
    }

    public function test_cancelado_exige_motivo(): void
    {
        $this->assertTrue(StatusOS::exigeMotivo(StatusOS::CANCELADO));
        $this->assertFalse(StatusOS::exigeMotivo(StatusOS::PRONTO));
    }

    public function test_labels_de_todos_os_status(): void
    {
        foreach (StatusOS::todos() as $status) {
            $this->assertNotSame('', StatusOS::label($status));
        }
    }
}
