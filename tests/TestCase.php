<?php

namespace Tests;

use App\Models\OrdemServico;
use App\Models\VersaoOrcamento;
use App\Services\AcessoPublico;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** A suíte anterior à troca de idioma fixa pt-BR; os testes de i18n sobrescrevem. */
    protected function setUp(): void
    {
        parent::setUp();

        $this->app->setLocale('pt_BR');
        $this->withUnencryptedCookie('bancada_lang', 'pt_BR');
    }

    /** Passa pela confirmação de identidade do cliente e devolve o token do link. */
    protected function confirmarOrcamento(VersaoOrcamento $versao): string
    {
        $token = (string) $versao->token_publico_cifrado;
        $this->confirmarIdentidade('orcamento.publico.confirmar', $token, $versao->ordemServico);

        return $token;
    }

    protected function confirmarAcompanhamento(OrdemServico $os): string
    {
        $token = (string) $os->token_acompanhamento_cifrado;
        $this->confirmarIdentidade('acompanhamento.publico.confirmar', $token, $os);

        return $token;
    }

    private function confirmarIdentidade(string $rota, string $token, OrdemServico $os): void
    {
        $this->post(route($rota, $token), ['codigo' => app(AcessoPublico::class)->desafio($os)['esperado']])
            ->assertSessionHasNoErrors()
            ->assertRedirect();
    }
}
