<?php

namespace Tests\Feature;

use App\Domain\OS\StatusOS;
use App\Models\Aparelho;
use App\Models\Convite;
use App\Models\OrdemServico;
use App\Models\User;
use App\Support\LinkAssinado;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LinksPublicosTest extends TestCase
{
    use RefreshDatabase;

    private function ordem(array $cliente = []): OrdemServico
    {
        $os = OrdemServico::factory()->create(['status' => StatusOS::EM_CONSERTO]);
        $os->cliente->update(['nome' => 'Marina Albuquerque', 'whatsapp' => '11912345678', 'cpf_cnpj' => null, ...$cliente]);
        Aparelho::factory()->create(['ordem_servico_id' => $os->id, 'marca' => 'Samsung', 'modelo' => 'Galaxy A54']);

        return $os->fresh();
    }

    public function test_banco_guarda_so_o_hash_do_token(): void
    {
        $os = $this->ordem();
        $token = (string) $os->token_acompanhamento_cifrado;

        $this->assertSame(LinkAssinado::hash($token), $os->token_acompanhamento);
        $this->assertDatabaseMissing('ordens_servico', ['token_acompanhamento' => $token]);
        $this->assertDatabaseMissing('ordens_servico', ['token_acompanhamento_cifrado' => $token]);
    }

    public function test_assinatura_adulterada_ou_de_outro_tipo_e_recusada(): void
    {
        $token = (string) $this->ordem()->token_acompanhamento_cifrado;
        $adulterado = substr($token, 0, -1).($token[-1] === 'a' ? 'b' : 'a');

        $this->get(route('acompanhamento.publico', $adulterado))->assertNotFound();
        $this->get(route('orcamento.publico', $token))->assertNotFound();
        $this->get(route('convite.show', $token))->assertNotFound();
    }

    public function test_nada_do_cliente_aparece_antes_da_confirmacao(): void
    {
        $os = $this->ordem();

        $this->get(route('acompanhamento.publico', $os->token_acompanhamento_cifrado))
            ->assertOk()
            ->assertDontSee('Marina')
            ->assertDontSee('Galaxy A54')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_codigo_errado_e_bloqueado_depois_de_cinco_tentativas(): void
    {
        $token = (string) $this->ordem()->token_acompanhamento_cifrado;

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('acompanhamento.publico.confirmar', $token), ['codigo' => '0000'])->assertSessionHasErrors('codigo');
        }
        $this->post(route('acompanhamento.publico.confirmar', $token), ['codigo' => '5678'])->assertStatus(429);
        $this->get(route('acompanhamento.publico', $token))->assertDontSee('Marina');
    }

    public function test_confirmacao_vale_trinta_minutos(): void
    {
        $token = $this->confirmarAcompanhamento($this->ordem());

        $this->get(route('acompanhamento.publico', $token))->assertSee('Galaxy A54');
        $this->travel(31)->minutes();
        $this->get(route('acompanhamento.publico', $token))->assertDontSee('Galaxy A54');
    }

    public function test_cliente_sem_telefone_nem_documento_confirma_com_pin(): void
    {
        $os = $this->ordem(['whatsapp' => '', 'cpf_cnpj' => null]);
        $token = (string) $os->token_acompanhamento_cifrado;

        $this->post(route('acompanhamento.publico.confirmar', $token), ['codigo' => $os->pinConfirmacao()])->assertSessionHasNoErrors();
        $this->get(route('acompanhamento.publico', $token))->assertSee('Galaxy A54');
    }

    public function test_link_expirado_e_renovacao_emite_token_novo(): void
    {
        $os = $this->ordem();
        $antigo = (string) $os->token_acompanhamento_cifrado;
        $os->forceFill(['token_acompanhamento_expira_em' => now()->subMinute()])->save();

        $this->get(route('acompanhamento.publico', $antigo))->assertStatus(410)->assertDontSee('Marina');

        $dono = User::factory()->create(['loja_id' => $os->loja_id, 'papel' => User::PAPEL_DONO]);
        $this->actingAs($dono)->post(route('os.acompanhamento.renovar', $os))->assertRedirect();

        $novo = (string) $os->fresh()->token_acompanhamento_cifrado;
        $this->assertNotSame($antigo, $novo);
        $this->get(route('acompanhamento.publico', $antigo))->assertNotFound();
        $this->get(route('acompanhamento.publico', $novo))->assertOk();
    }

    public function test_outra_loja_nao_renova_o_link(): void
    {
        $os = $this->ordem();
        $intruso = User::factory()->create(['loja_id' => OrdemServico::factory()->create()->loja_id, 'papel' => User::PAPEL_DONO]);

        $this->actingAs($intruso)->post(route('os.acompanhamento.renovar', $os))->assertForbidden();
    }

    public function test_convite_pede_o_email_antes_de_mostrar_o_formulario(): void
    {
        $convite = Convite::factory()->create(['email' => 'pessoa@example.com']);
        $token = (string) $convite->token_cifrado;

        $this->get(route('convite.show', $token))->assertOk()->assertDontSee('pessoa@example.com');
        $this->post(route('convite.aceitar', $token), ['password' => 'senha-segura-123', 'password_confirmation' => 'senha-segura-123'])
            ->assertSessionHasErrors('codigo');
        $this->assertDatabaseMissing('users', ['email' => 'pessoa@example.com']);
    }

    public function test_migracao_troca_token_antigo_por_link_assinado(): void
    {
        $os = $this->ordem();
        $migracao = require database_path('migrations/2026_12_30_000001_links_publicos_assinados.php');

        $migracao->down();
        DB::table('ordens_servico')->where('id', $os->id)->update(['token_acompanhamento' => 'token-antigo-em-texto']);
        $migracao->up();

        $os = $os->fresh();
        $token = (string) $os->token_acompanhamento_cifrado;
        $this->assertTrue(LinkAssinado::valido(LinkAssinado::ACOMPANHAMENTO, $token));
        $this->assertSame(LinkAssinado::hash($token), $os->token_acompanhamento);
        $this->assertTrue($os->token_acompanhamento_expira_em->isFuture());
        $this->get(route('acompanhamento.publico', 'token-antigo-em-texto'))->assertNotFound();
    }
}
