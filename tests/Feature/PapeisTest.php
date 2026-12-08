<?php

namespace Tests\Feature;

use App\Domain\OS\StatusOS;
use App\Models\Cliente;
use App\Models\Loja;
use App\Models\OrdemServico;
use App\Models\User;
use App\Models\VersaoOrcamento;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PapeisTest extends TestCase
{
    use RefreshDatabase;

    public function test_apenas_dono_acessa_relatorios_e_configuracoes(): void
    {
        $loja = Loja::factory()->create();
        $dono = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_DONO]);
        $atendente = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_ATENDENTE]);
        $tecnico = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_TECNICO]);

        $this->actingAs($dono)->get(route('relatorios.index'))->assertOk();
        $this->actingAs($dono)->get(route('configuracoes.edit'))->assertOk();

        $this->actingAs($atendente)->get(route('relatorios.index'))->assertForbidden();
        $this->actingAs($atendente)->get(route('configuracoes.edit'))->assertForbidden();

        $this->actingAs($tecnico)->get(route('relatorios.index'))->assertForbidden();
        $this->actingAs($tecnico)->get(route('configuracoes.edit'))->assertForbidden();
    }

    public function test_atendente_pode_criar_os_mas_tecnico_nao(): void
    {
        $loja = Loja::factory()->create();
        $atendente = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_ATENDENTE]);
        $tecnico = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_TECNICO]);

        $payload = [
            'cliente_nome' => 'Cliente',
            'tipo' => 'Celular',
            'defeito_relatado' => 'Defeito',
            'prioridade' => 'normal',
        ];

        $this->actingAs($tecnico)->post(route('os.store'), $payload)->assertForbidden();
        $this->actingAs($atendente)->post(route('os.store'), $payload)->assertRedirect();
    }

    public function test_tecnico_pode_orcar_mas_atendente_nao(): void
    {
        $loja = Loja::factory()->create();
        $tecnico = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_TECNICO]);
        $atendente = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_ATENDENTE]);
        $os = OrdemServico::factory()->create([
            'loja_id' => $loja->id,
            'cliente_id' => Cliente::factory()->create(['loja_id' => $loja->id])->id,
            'status' => StatusOS::EM_DIAGNOSTICO,
        ]);

        $payload = [
            'itens' => [['tipo' => 'servico', 'descricao' => 'Mão de obra', 'quantidade' => 1, 'valor_unitario' => '100,00']],
        ];

        $this->actingAs($atendente)->post(route('os.orcamento.salvar', $os), $payload)->assertForbidden();
        $this->actingAs($tecnico)->post(route('os.orcamento.salvar', $os), $payload)->assertRedirect();
    }

    public function test_so_dono_e_atendente_aprovam_ou_recusam_orcamento_no_balcao(): void
    {
        $loja = Loja::factory()->create();
        $cliente = Cliente::factory()->create(['loja_id' => $loja->id]);
        $decisoes = [
            StatusOS::APROVADO => VersaoOrcamento::STATUS_APROVADO,
            StatusOS::RECUSADO => VersaoOrcamento::STATUS_RECUSADO,
        ];

        foreach ($decisoes as $destino => $statusVersao) {
            foreach ([User::PAPEL_TECNICO, User::PAPEL_DONO, User::PAPEL_ATENDENTE] as $papel) {
                $usuario = User::factory()->create(['loja_id' => $loja->id, 'papel' => $papel]);
                $os = OrdemServico::factory()->create([
                    'loja_id' => $loja->id,
                    'cliente_id' => $cliente->id,
                    'status' => StatusOS::AGUARDANDO_APROVACAO,
                ]);
                $versao = VersaoOrcamento::factory()->create(['ordem_servico_id' => $os->id, 'status' => VersaoOrcamento::STATUS_ENVIADO]);

                $resposta = $this->actingAs($usuario)->post(route('os.transicionar', $os), ['status' => $destino]);

                if ($papel === User::PAPEL_TECNICO) {
                    $resposta->assertForbidden();
                    $this->assertSame(StatusOS::AGUARDANDO_APROVACAO, $os->fresh()->status);
                    $this->assertSame(VersaoOrcamento::STATUS_ENVIADO, $versao->fresh()->status);
                } else {
                    $resposta->assertRedirect()->assertSessionHasNoErrors();
                    $this->assertSame($destino, $os->fresh()->status);
                    $this->assertSame($statusVersao, $versao->fresh()->status);
                }
            }
        }
    }
}
