<?php

namespace Tests\Feature;

use App\Domain\OS\StatusOS;
use App\Models\Cliente;
use App\Models\ItemOrcamento;
use App\Models\Loja;
use App\Models\OrdemServico;
use App\Models\User;
use App\Models\VersaoOrcamento;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;

class PdfRelatorioTest extends TestCase
{
    use RefreshDatabase;

    public function test_pdf_entrada_contem_dados_da_os(): void
    {
        $loja = Loja::factory()->create(['nome' => 'Loja PDF']);
        $dono = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_DONO]);
        $cliente = Cliente::factory()->create(['loja_id' => $loja->id, 'nome' => 'Cliente PDF']);
        $os = OrdemServico::factory()->create(['loja_id' => $loja->id, 'cliente_id' => $cliente->id, 'numero' => 7, 'defeito_relatado' => 'Tela quebrada']);
        $os->aparelho()->create(['tipo' => 'Celular', 'marca' => 'Samsung', 'modelo' => 'A54']);

        $response = $this->actingAs($dono)->get(route('os.documentos.entrada', $os));
        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $conteudo = $response->baseResponse instanceof StreamedResponse ? $response->streamedContent() : $response->getContent();
        $this->assertStringContainsString('%PDF', $conteudo);
    }

    public function test_relatorio_calcula_numeros_corretos(): void
    {
        $loja = Loja::factory()->create();
        $dono = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_DONO]);
        $tecnico = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_TECNICO, 'name' => 'Tecnico Um']);
        $cliente = Cliente::factory()->create(['loja_id' => $loja->id]);

        // OS entregue com valor 100,00, criada 3 dias antes da entrega
        $entregue = OrdemServico::factory()->create([
            'loja_id' => $loja->id,
            'cliente_id' => $cliente->id,
            'tecnico_id' => $tecnico->id,
            'status' => StatusOS::ENTREGUE,
            'numero' => 1,
            'valor_recebido_centavos' => 10000,
            'entregue_em' => now(),
            'created_at' => now()->subDays(3),
        ]);
        $entregue->aparelho()->create(['tipo' => 'Celular']);
        $entregue->pagamentos()->create([
            'loja_id' => $loja->id,
            'forma' => 'pix',
            'valor_centavos' => 10000,
            'recebido_em' => now()->toDateString(),
        ]);

        // OS recebida
        $recebida = OrdemServico::factory()->create([
            'loja_id' => $loja->id,
            'cliente_id' => $cliente->id,
            'status' => StatusOS::RECEBIDO,
            'numero' => 2,
        ]);
        $recebida->aparelho()->create(['tipo' => 'TV']);

        // Orçamentos decidido: 1 aprovado, 1 recusado => 50%
        $vAprov = VersaoOrcamento::factory()->create(['ordem_servico_id' => $entregue->id, 'status' => VersaoOrcamento::STATUS_APROVADO, 'numero_versao' => 1]);
        $vRec = VersaoOrcamento::factory()->create(['ordem_servico_id' => $recebida->id, 'status' => VersaoOrcamento::STATUS_RECUSADO, 'numero_versao' => 1]);
        ItemOrcamento::factory()->create(['versao_orcamento_id' => $vAprov->id, 'tipo' => 'servico', 'descricao' => 'Troca de tela', 'quantidade' => 2]);

        $response = $this->actingAs($dono)->get(route('relatorios.index'));
        $response->assertOk();
        $response->assertViewHas('receitaMes', 10000);
        $response->assertViewHas('receitaAno', 10000);
        $response->assertViewHas('ticketMedio', 10000);
        $response->assertViewHas('taxaAprovacao', 50);

        $porEtapa = collect($response->viewData('porEtapa'));
        $this->assertSame(1, $porEtapa->firstWhere('status', StatusOS::ENTREGUE)['total']);
        $this->assertSame(1, $porEtapa->firstWhere('status', StatusOS::RECEBIDO)['total']);

        $tempo = collect($response->viewData('tempoPorTecnico'));
        $this->assertSame('Tecnico Um', $tempo->first()['nome']);
        $this->assertSame(1, $tempo->first()['quantidade']);
        $this->assertEquals(3.0, $tempo->first()['media_dias']);
    }

    public function test_tempo_medio_na_bancada_nunca_fica_negativo(): void
    {
        $loja = Loja::factory()->create();
        $dono = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_DONO]);
        $tecnico = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_TECNICO]);
        $cliente = Cliente::factory()->create(['loja_id' => $loja->id]);

        // dado inconsistente (criada depois de entregue): o relatório não pode mostrar dias negativos
        $os = OrdemServico::factory()->create([
            'loja_id' => $loja->id, 'cliente_id' => $cliente->id, 'tecnico_id' => $tecnico->id,
            'status' => StatusOS::ENTREGUE, 'numero' => 1, 'entregue_em' => now()->subDays(2), 'created_at' => now(),
        ]);
        $os->aparelho()->create(['tipo' => 'Celular']);

        $tempo = collect($this->actingAs($dono)->get(route('relatorios.index'))->viewData('tempoPorTecnico'));
        $this->assertSame(0.0, $tempo->first()['media_dias']);
    }

    public function test_csv_exporta_com_bom_e_ponto_e_virgula(): void
    {
        $loja = Loja::factory()->create();
        $dono = User::factory()->create(['loja_id' => $loja->id, 'papel' => User::PAPEL_DONO]);

        $response = $this->actingAs($dono)->get(route('relatorios.csv'));
        $response->assertOk();
        $content = $response->baseResponse instanceof StreamedResponse ? $response->streamedContent() : $response->getContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('Relatório Bancada', $content);
        $this->assertStringContainsString(';', $content);
    }
}
