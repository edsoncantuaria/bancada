<?php

namespace Tests\Feature;

use App\Domain\OS\StatusOS;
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
            ->assertSee('Cada aparelho vira uma ficha.');
    }

    public function test_numeros_da_landing_vem_do_codigo_e_nao_de_um_texto_fixo(): void
    {
        $transicoes = collect(StatusOS::transicoes())->flatten()->count();

        $this->get('/')
            ->assertOk()
            ->assertSee('data-lp-count="'.$transicoes.'"', false)
            ->assertSee('data-lp-count="7"', false)
            ->assertSee('data-lp-count="3"', false);
    }

    public function test_limites_do_produto_estao_declarados_na_landing(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Não emite nota fiscal')
            ->assertSee('Não cobra online')
            ->assertSee('Não guarda a senha do aparelho');
    }
}
