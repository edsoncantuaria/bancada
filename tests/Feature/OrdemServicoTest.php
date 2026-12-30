<?php

namespace Tests\Feature;

use App\Domain\OS\StatusOS;
use App\Models\Cliente;
use App\Models\Loja;
use App\Models\OrdemServico;
use App\Models\User;
use App\Models\VersaoOrcamento;
use App\Services\NumeroOSService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrdemServicoTest extends TestCase
{
    use RefreshDatabase;

    public function test_cria_os_com_checklist_e_foto_e_registra_evento(): void
    {
        Storage::fake('local');
        $loja = Loja::factory()->create();
        $dono = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_DONO]);

        $response = $this->actingAs($dono)->post(route('os.store'), [
            'cliente_nome' => 'Ana Souza',
            'cliente_whatsapp' => '(11) 99999-0001',
            'tipo' => 'Celular',
            'marca' => 'Samsung',
            'modelo' => 'A54',
            'defeito_relatado' => 'Não liga',
            'checklist_estado' => ['tela_trincada' => '1', 'nao_liga' => '1'],
            'informou_senha' => '1',
            'prioridade' => 'normal',
            'fotos' => [UploadedFile::fake()->createWithContent('entrada.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='))],
        ]);

        $os = OrdemServico::query()->first();
        $this->assertNotNull($os);
        $response->assertRedirect(route('os.show', $os));

        $this->assertSame(StatusOS::RECEBIDO, $os->status);
        $this->assertSame(1, $os->numero);
        $this->assertSame('OS-0001', $os->numeroFormatado());
        $this->assertTrue((bool) $os->checklist_estado['tela_trincada']);
        $this->assertTrue((bool) $os->checklist_estado['nao_liga']);
        $this->assertFalse((bool) $os->checklist_estado['oxidacao']);
        $this->assertTrue($os->informou_senha);
        $this->assertDatabaseHas('eventos_os', ['ordem_servico_id' => $os->id, 'de_status' => null, 'para_status' => StatusOS::RECEBIDO]);
        $this->assertCount(1, $os->fotos);
        Storage::disk('local')->assertExists($os->fotos->first()->caminho);
    }

    public function test_numeracao_e_sequencial_por_loja_e_nao_repete(): void
    {
        $lojaA = Loja::factory()->create();
        $lojaB = Loja::factory()->create();
        $service = app(NumeroOSService::class);

        $n1 = $service->reservar($lojaA->id, fn (int $n) => $n);
        OrdemServico::factory()->create(['loja_id' => $lojaA->id, 'numero' => $n1, 'cliente_id' => Cliente::factory()->create(['loja_id' => $lojaA->id])->id]);
        $n2 = $service->reservar($lojaA->id, fn (int $n) => $n);
        $nB = $service->reservar($lojaB->id, fn (int $n) => $n);

        $this->assertSame(1, $n1);
        $this->assertSame(2, $n2);
        $this->assertSame(1, $nB);
    }

    public function test_fluxo_completo_ate_entrega(): void
    {
        Storage::fake('local');
        $loja = Loja::factory()->create();
        $dono = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_DONO]);
        $tecnico = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_TECNICO]);

        $this->actingAs($dono)->post(route('os.store'), [
            'cliente_nome' => 'Cliente Fluxo',
            'cliente_whatsapp' => '11999990000',
            'tipo' => 'Celular',
            'marca' => 'Apple',
            'modelo' => 'iPhone 12',
            'defeito_relatado' => 'Bateria ruim',
            'prioridade' => 'normal',
        ])->assertRedirect();

        $os = OrdemServico::query()->firstOrFail();

        // técnico registra o diagnóstico (obrigatório para enviar o orçamento)
        $this->actingAs($tecnico)->post(route('os.diagnostico.salvar', $os), [
            'diagnostico_tecnico' => 'Bateria inchada; substituição necessária.',
        ])->assertRedirect();

        // técnico salva e envia orçamento
        $this->actingAs($tecnico)->post(route('os.orcamento.salvar', $os), [
            'itens' => [
                ['tipo' => 'peca', 'descricao' => 'Bateria', 'quantidade' => 1, 'valor_unitario' => '150,00', 'custo' => '80,00'],
                ['tipo' => 'servico', 'descricao' => 'Mão de obra', 'quantidade' => 1, 'valor_unitario' => '50,00', 'custo' => ''],
            ],
            'desconto_tipo' => 'valor',
            'desconto_valor' => '10,00',
            'garantia_dias' => 90,
            'prazo_entrega_dias' => 2,
        ])->assertRedirect();

        $versao = VersaoOrcamento::query()->firstOrFail();
        $this->assertSame(19000, $versao->total_centavos);
        $this->assertSame(VersaoOrcamento::STATUS_RASCUNHO, $versao->status);

        $this->actingAs($tecnico)->post(route('os.orcamento.enviar', [$os, $versao]))->assertRedirect();
        $os->refresh();
        $versao->refresh();
        $this->assertSame(StatusOS::AGUARDANDO_APROVACAO, $os->status);
        $this->assertSame(VersaoOrcamento::STATUS_ENVIADO, $versao->status);
        $this->assertNotNull($versao->token_publico);

        // cliente aprova no link público
        $this->post(route('orcamento.publico.decidir', $this->confirmarOrcamento($versao)), ['decisao' => 'aprovar'])
            ->assertRedirect();
        $os->refresh();
        $this->assertSame(StatusOS::APROVADO, $os->status);

        // técnico conserta, confere checklist de saída (6/6) e marca pronto
        $this->actingAs($tecnico)->post(route('os.transicionar', $os), ['status' => StatusOS::EM_CONSERTO])->assertRedirect();
        $this->actingAs($tecnico)->post(route('os.laudo.salvar', $os), [
            'checklist_saida' => array_fill_keys(array_keys(OrdemServico::CHECKLIST_SAIDA_OPCOES), '1'),
            'laudo_tecnico' => 'Conector substituído e aparelho testado.',
        ])->assertRedirect();
        $this->actingAs($tecnico)->post(route('os.transicionar', $os), ['status' => StatusOS::PRONTO])->assertRedirect();

        // atendente entrega
        $atendente = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_ATENDENTE]);
        $this->actingAs($atendente)->post(route('os.entregar', $os), [
            'forma_pagamento' => 'pix',
            'valor_recebido' => '190,00',
        ])->assertRedirect();

        $os->refresh();
        $this->assertSame(StatusOS::ENTREGUE, $os->status);
        $this->assertSame(19000, $os->valor_recebido_centavos);
        $this->assertNotNull($os->entregue_em);
        $this->assertDatabaseHas('pagamentos', ['ordem_servico_id' => $os->id, 'valor_centavos' => 19000, 'forma' => 'pix']);
    }
}
