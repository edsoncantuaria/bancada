<?php

namespace Tests\Feature;

use App\Domain\OS\StatusOS;
use App\Models\Cliente;
use App\Models\Loja;
use App\Models\OrdemServico;
use App\Models\User;
use App\Models\VersaoOrcamento;
use App\Services\OrcamentoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrcamentoPublicoTest extends TestCase
{
    use RefreshDatabase;

    private function prepararOrcamentoEnviado(): array
    {
        $loja = Loja::factory()->create();
        $dono = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_DONO]);
        $os = OrdemServico::factory()->create(['loja_id' => $loja->id, 'status' => StatusOS::EM_DIAGNOSTICO, 'diagnostico_tecnico' => 'Conector com mau contato.', 'cliente_id' => Cliente::factory()->create(['loja_id' => $loja->id])->id]);
        $os->aparelho()->create(['tipo' => 'Celular', 'marca' => 'Samsung', 'modelo' => 'A54']);

        $service = app(OrcamentoService::class);
        $versao = $service->salvarRascunho($os, [
            ['tipo' => 'servico', 'descricao' => 'Troca', 'quantidade' => 1, 'valor_unitario_centavos' => 10000, 'custo_centavos' => null],
        ], null, 0, 90, 2, null);
        $versao = $service->enviar($versao, $dono);

        return [$loja, $dono, $os->fresh(), $versao->fresh()];
    }

    public function test_token_errado_retorna_404(): void
    {
        $this->get(route('orcamento.publico', 'token-inexistente'))->assertNotFound();
    }

    public function test_token_expirado_nao_aprova(): void
    {
        [, , , $versao] = $this->prepararOrcamentoEnviado();
        $token = $this->confirmarOrcamento($versao);
        $versao->update(['token_expira_em' => now()->subMinute()]);

        $this->post(route('orcamento.publico.decidir', $token), ['decisao' => 'aprovar'])
            ->assertSessionHasErrors('link');
        $this->assertDatabaseHas('versoes_orcamento', ['id' => $versao->id, 'status' => VersaoOrcamento::STATUS_ENVIADO]);
    }

    public function test_versao_antiga_nao_aprova_e_cliente_ve_orcamento_atualizado(): void
    {
        [$loja, $dono, $os, $versao1] = $this->prepararOrcamentoEnviado();
        $tokenAntigo = $this->confirmarOrcamento($versao1);

        // cria nova versão (invalida a antiga)
        $service = app(OrcamentoService::class);
        $versao2 = $service->salvarRascunho($os->fresh(), [
            ['tipo' => 'servico', 'descricao' => 'Troca revisada', 'quantidade' => 1, 'valor_unitario_centavos' => 12000, 'custo_centavos' => null],
        ], null, 0, 90, 2, null);
        $service->enviar($versao2, $dono);

        $versao1->refresh();
        $this->assertNotNull($versao1->token_publico);
        $this->assertSame(VersaoOrcamento::STATUS_INVALIDADO, $versao1->status);

        // link antigo continua acessível, mas mostra que foi atualizado e não aceita decisão
        $this->get(route('orcamento.publico', $tokenAntigo))
            ->assertOk()
            ->assertSee('orçamento foi atualizado');

        $this->post(route('orcamento.publico.decidir', $tokenAntigo), ['decisao' => 'aprovar'])
            ->assertSessionHasErrors('link');
        $this->assertSame(VersaoOrcamento::STATUS_INVALIDADO, $versao1->fresh()->status);
    }

    public function test_orcamento_ja_decidido_nao_muda(): void
    {
        [, , $os, $versao] = $this->prepararOrcamentoEnviado();
        $token = $this->confirmarOrcamento($versao);

        $this->post(route('orcamento.publico.decidir', $token), ['decisao' => 'aprovar'])->assertRedirect();
        $this->post(route('orcamento.publico.decidir', $token), ['decisao' => 'recusar'])
            ->assertSessionHasErrors('link');

        $versao->refresh();
        $os->refresh();
        $this->assertSame(VersaoOrcamento::STATUS_APROVADO, $versao->status);
        $this->assertSame(StatusOS::APROVADO, $os->status);
    }

    public function test_aprovacao_registra_ip_e_user_agent(): void
    {
        [, , , $versao] = $this->prepararOrcamentoEnviado();
        $token = $this->confirmarOrcamento($versao);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->post(route('orcamento.publico.decidir', $token), ['decisao' => 'aprovar'], [
                'User-Agent' => 'TesteMobile/1.0',
            ])->assertRedirect();

        $versao->refresh();
        $this->assertSame('203.0.113.10', $versao->decidido_ip);
        $this->assertSame('TesteMobile/1.0', $versao->decidido_user_agent);
        $this->assertNotNull($versao->decidido_em);
    }

    public function test_nao_aprova_quando_os_nao_esta_aguardando(): void
    {
        [, , $os, $versao] = $this->prepararOrcamentoEnviado();
        $token = $this->confirmarOrcamento($versao);
        $os->update(['status' => StatusOS::EM_CONSERTO]);

        $this->post(route('orcamento.publico.decidir', $token), ['decisao' => 'aprovar'])
            ->assertSessionHasErrors('link');
    }
}
