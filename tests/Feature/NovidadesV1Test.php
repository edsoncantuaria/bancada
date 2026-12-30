<?php

namespace Tests\Feature;

use App\Domain\OS\StatusOS;
use App\Models\Aparelho;
use App\Models\Cliente;
use App\Models\Loja;
use App\Models\MovimentacaoPeca;
use App\Models\OrdemServico;
use App\Models\Peca;
use App\Models\User;
use App\Models\VersaoOrcamento;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NovidadesV1Test extends TestCase
{
    use RefreshDatabase;

    public function test_estoque_pecas_entrada_reserva_e_baixa_automatica_ao_pronto(): void
    {
        $loja = Loja::factory()->create();
        $tecnico = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_TECNICO]);
        $cliente = Cliente::factory()->create(['loja_id' => $loja->id]);

        $this->actingAs($tecnico)->post(route('pecas.store'), [
            'sku' => 'PEC-900',
            'nome' => 'Tela OLED A54',
            'categoria' => 'Tela',
            'saldo' => 2,
            'minimo' => 2,
            'custo' => '180,00',
            'venda' => '320,00',
        ])->assertRedirect(route('pecas.index'));

        $peca = Peca::query()->where('sku', 'PEC-900')->firstOrFail();
        $this->assertSame(2, $peca->saldo);

        // Entrada manual +1
        $this->actingAs($tecnico)->post(route('pecas.entrada', $peca), [
            'quantidade' => 1,
            'referencia' => 'NF 123',
        ])->assertRedirect(route('pecas.index'));
        $this->assertSame(3, $peca->refresh()->saldo);

        // Cria OS, orça vinculando a peça, envia e aprova
        $os = OrdemServico::factory()->create([
            'loja_id' => $loja->id,
            'cliente_id' => $cliente->id,
            'status' => StatusOS::EM_DIAGNOSTICO,
            'diagnostico_tecnico' => 'Display com falha; troca necessária.',
        ]);
        Aparelho::factory()->create(['ordem_servico_id' => $os->id]);

        $this->actingAs($tecnico)->post(route('os.orcamento.salvar', $os), [
            'itens' => [
                ['tipo' => 'peca', 'peca_id' => $peca->id, 'descricao' => $peca->nome, 'quantidade' => 2, 'valor_unitario' => '320,00'],
            ],
        ])->assertRedirect();

        $versao = VersaoOrcamento::query()->where('ordem_servico_id', $os->id)->firstOrFail();
        $this->actingAs($tecnico)->post(route('os.orcamento.enviar', [$os, $versao]))->assertRedirect();
        $versao->refresh();

        $this->post(route('orcamento.publico.decidir', $this->confirmarOrcamento($versao)), ['decisao' => 'aprovar'])->assertRedirect();
        $this->assertDatabaseHas('movimentacoes_peca', [
            'peca_id' => $peca->id,
            'ordem_servico_id' => $os->id,
            'tipo' => MovimentacaoPeca::TIPO_RESERVA,
        ]);

        // Move para em_conserto, preenche checklist de saída e marca pronto -> baixa automática de 2 un.
        $this->actingAs($tecnico)->post(route('os.transicionar', $os), ['status' => StatusOS::EM_CONSERTO])->assertRedirect();
        $this->actingAs($tecnico)->post(route('os.laudo.salvar', $os), [
            'checklist_saida' => array_fill_keys(array_keys(OrdemServico::CHECKLIST_SAIDA_OPCOES), '1'),
            'laudo_tecnico' => 'Tela substituída.',
        ])->assertRedirect();
        $this->actingAs($tecnico)->post(route('os.transicionar', $os), ['status' => StatusOS::PRONTO])->assertRedirect();

        $this->assertSame(1, $peca->refresh()->saldo);
        $this->assertTrue($peca->emAlerta());
        $this->assertDatabaseHas('movimentacoes_peca', [
            'peca_id' => $peca->id,
            'ordem_servico_id' => $os->id,
            'tipo' => MovimentacaoPeca::TIPO_BAIXA_AUTOMATICA,
            'quantidade' => -2,
        ]);

        // Filtro em alerta exibe a peça
        $this->actingAs($tecnico)->get(route('pecas.index', ['filtro' => 'alerta']))
            ->assertOk()
            ->assertSee('PEC-900')
            ->assertSee('Abaixo do mínimo');
    }

    public function test_cadastro_rapido_de_peca_sem_categoria_devolve_a_opcao(): void
    {
        $dono = User::factory()->create(['loja_id' => Loja::factory()->create()->id, 'papel' => User::PAPEL_DONO]);

        $this->actingAs($dono)->postJson(route('pecas.store'), ['sku' => 'pec-rapida', 'nome' => 'Alto-falante', 'saldo' => 1, 'minimo' => 0, 'venda' => '40,00'])
            ->assertCreated()
            ->assertJsonPath('label', 'PEC-RAPIDA — Alto-falante (1)');
    }

    public function test_idor_pecas_bloqueia_outra_loja(): void
    {
        $lojaA = Loja::factory()->create();
        $lojaB = Loja::factory()->create();
        $userB = User::factory()->create(['loja_id' => $lojaB->id, 'papel' => User::PAPEL_DONO]);

        $pecaA = Peca::query()->create([
            'loja_id' => $lojaA->id,
            'sku' => 'PEC-A1',
            'nome' => 'Peça Secreta Loja A',
            'saldo' => 5,
            'minimo' => 2,
            'custo_centavos' => 1000,
            'venda_centavos' => 2000,
        ]);

        $this->actingAs($userB)->get(route('pecas.index'))
            ->assertOk()
            ->assertDontSee('Peça Secreta Loja A');

        $this->actingAs($userB)->post(route('pecas.entrada', $pecaA), [
            'quantidade' => 10,
        ])->assertForbidden();
    }

    public function test_acompanhamento_publico_mostra_trilho_e_nunca_expoe_nota_interna(): void
    {
        $loja = Loja::factory()->create(['nome' => 'Oficina Teste']);
        $cliente = Cliente::factory()->create(['loja_id' => $loja->id, 'nome' => 'Ana Souza']);
        $os = OrdemServico::factory()->create([
            'loja_id' => $loja->id,
            'cliente_id' => $cliente->id,
            'status' => StatusOS::EM_CONSERTO,
            'observacoes_internas' => 'SEGREDO INTERNO DA EQUIPE',
            'mensagem_ao_cliente' => 'Seu aparelho está na bancada.',
        ]);
        Aparelho::factory()->create(['ordem_servico_id' => $os->id, 'marca' => 'Samsung', 'modelo' => 'Galaxy A54']);

        $this->get(route('acompanhamento.publico', $this->confirmarAcompanhamento($os)))
            ->assertOk()
            ->assertSee($os->numeroFormatado())
            ->assertSee('Samsung Galaxy A54')
            ->assertSee('Ana ***')
            ->assertSee('Seu aparelho está na bancada.')
            ->assertDontSee('SEGREDO INTERNO DA EQUIPE');

        $this->get(route('acompanhamento.publico', 'token-inexistente'))->assertNotFound();
    }

    public function test_trava_checklist_saida_bloqueia_pronto_e_laudo_sai_no_pdf_entrega(): void
    {
        $loja = Loja::factory()->create();
        $tecnico = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_TECNICO]);
        $cliente = Cliente::factory()->create(['loja_id' => $loja->id]);
        $os = OrdemServico::factory()->create([
            'loja_id' => $loja->id,
            'cliente_id' => $cliente->id,
            'status' => StatusOS::EM_CONSERTO,
            'checklist_saida' => ['liga_normal' => true],
        ]);
        Aparelho::factory()->create(['ordem_servico_id' => $os->id]);

        // Tenta mover para pronto com checklist incompleto (1/6) -> bloqueado
        $this->actingAs($tecnico)->post(route('os.transicionar', $os), [
            'status' => StatusOS::PRONTO,
        ])->assertSessionHasErrors('checklist_saida');
        $this->assertSame(StatusOS::EM_CONSERTO, $os->refresh()->status);

        // Completa os 6 testes e salva laudo
        $this->actingAs($tecnico)->post(route('os.laudo.salvar', $os), [
            'checklist_saida' => array_fill_keys(array_keys(OrdemServico::CHECKLIST_SAIDA_OPCOES), '1'),
            'laudo_tecnico' => 'Laudo final: módulo trocado e vedação refeita.',
        ])->assertRedirect();

        // Agora transiciona para Pronto com sucesso
        $this->actingAs($tecnico)->post(route('os.transicionar', $os), [
            'status' => StatusOS::PRONTO,
        ])->assertRedirect();
        $this->assertSame(StatusOS::PRONTO, $os->refresh()->status);

        // Verifica que o laudo está renderizado na view do termo de entrega
        $html = view('pdfs.entrega', [
            'os' => $os->load(['cliente', 'aparelho']),
            'loja' => $loja,
            'pagamento' => null,
        ])->render();
        $this->assertStringContainsString('Laudo final: módulo trocado e vedação refeita.', $html);
    }

    public function test_historico_agrupado_por_imei_na_ficha_do_cliente(): void
    {
        $loja = Loja::factory()->create();
        $dono = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_DONO]);
        $cliente = Cliente::factory()->create(['loja_id' => $loja->id, 'nome' => 'Carlos Pereira']);

        $os1 = OrdemServico::factory()->create(['loja_id' => $loja->id, 'cliente_id' => $cliente->id, 'numero' => 1, 'defeito_relatado' => 'Troca de tela']);
        Aparelho::factory()->create(['ordem_servico_id' => $os1->id, 'marca' => 'Samsung', 'modelo' => 'S23', 'serie_imei' => '358421098412301']);

        $os2 = OrdemServico::factory()->create(['loja_id' => $loja->id, 'cliente_id' => $cliente->id, 'numero' => 2, 'defeito_relatado' => 'Limpeza USB-C']);
        Aparelho::factory()->create(['ordem_servico_id' => $os2->id, 'marca' => 'Samsung', 'modelo' => 'S23', 'serie_imei' => '358421098412301']);

        $this->actingAs($dono)->get(route('clientes.show', $cliente))
            ->assertOk()
            ->assertSee('IMEI/SÉRIE 358421098412301')
            ->assertSee('1 aparelho(s) · 2 OS')
            ->assertSee('OS-0001')
            ->assertSee('OS-0002');

        // Busca em /clientes por IMEI encontra o cliente
        $this->actingAs($dono)->get(route('clientes.index', ['q' => '358421098412301']))
            ->assertOk()
            ->assertSee('Carlos Pereira');
    }
}
