<?php

namespace Tests\Feature;

use Tests\TestCase;

class LandingTest extends TestCase
{
    public function test_landing_publica_com_metadados_de_compartilhamento(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<link rel="canonical"', false)
            ->assertSee('property="og:image"', false)
            ->assertSee('name="description"', false)
            ->assertSee('Cada aparelho entra com registro.');
    }

    public function test_etapas_sem_numeracao_e_foto_real_com_credito(): void
    {
        $resposta = $this->get('/')->assertOk();

        foreach (['Recebido', 'Diagnóstico', 'Aprovação', 'Aprovado', 'Conserto', 'Pronto', 'Entregue'] as $etapa) {
            $resposta->assertSee($etapa);
        }

        $resposta->assertDontSee('01 Recebido')
            ->assertDontSee('07 Entregue')
            ->assertDontSee('data-lp-count', false)
            ->assertSee('/images/placa-celular.jpg', false)
            ->assertSee('Raimond Spekking, CC BY-SA 4.0');
    }

    public function test_limites_do_produto_estao_declarados_na_landing(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Não emite nota fiscal')
            ->assertSee('Não cobra online')
            ->assertSee('Não guarda a senha do aparelho');
    }
}
