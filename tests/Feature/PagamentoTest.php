<?php

namespace Tests\Feature;

use App\Domain\OS\StatusOS;
use App\Domain\Pagamento\CalculadoraParcelas;
use App\Models\Aparelho;
use App\Models\Cliente;
use App\Models\Loja;
use App\Models\OrdemServico;
use App\Models\Pagamento;
use App\Models\Parcela;
use App\Models\User;
use App\Models\VersaoOrcamento;
use App\Services\PagamentoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PagamentoTest extends TestCase
{
    use RefreshDatabase;

    private Loja $loja;

    private User $dono;

    protected function setUp(): void
    {
        parent::setUp();
        $this->loja = Loja::factory()->create();
        $this->dono = User::factory()->create(['loja_id' => $this->loja->id, 'papel' => User::PAPEL_DONO]);
    }

    private function osAprovada(int $total = 20000, string $status = StatusOS::PRONTO, ?Loja $loja = null): OrdemServico
    {
        $loja ??= $this->loja;
        $os = OrdemServico::factory()->create([
            'loja_id' => $loja->id,
            'cliente_id' => Cliente::factory()->create(['loja_id' => $loja->id, 'whatsapp' => '11999990001'])->id,
            'status' => $status,
            'diagnostico_tecnico' => 'Diagnóstico de teste.',
        ]);
        Aparelho::factory()->create(['ordem_servico_id' => $os->id]);
        VersaoOrcamento::factory()->create([
            'ordem_servico_id' => $os->id,
            'status' => VersaoOrcamento::STATUS_APROVADO,
            'subtotal_centavos' => $total,
            'total_centavos' => $total,
        ]);

        return $os->fresh();
    }

    private function plano(OrdemServico $os, string $plano, array $extra = [])
    {
        return $this->actingAs($this->dono)->post(route('os.pagamentos.plano', $os), $extra + [
            'plano' => $plano,
            'primeiro_vencimento' => now()->toDateString(),
        ]);
    }

    public function test_entrada_50_gera_duas_parcelas_que_fecham_com_o_total(): void
    {
        $os = $this->osAprovada(20001);
        $this->plano($os, CalculadoraParcelas::PLANO_ENTRADA_50)->assertRedirect();

        $parcelas = $os->parcelas()->get();
        $this->assertSame([10000, 10001], $parcelas->pluck('valor_centavos')->all());
        $this->assertSame(20001, (int) $parcelas->sum('valor_centavos'));
        $this->assertSame(CalculadoraParcelas::PLANO_ENTRADA_50, $os->fresh()->plano_pagamento);
    }

    public function test_parcelado_em_n_vezes_soma_exata_e_valida_limites(): void
    {
        $os = $this->osAprovada(10000);
        $this->plano($os, CalculadoraParcelas::PLANO_PARCELADO, ['num_parcelas' => 3])->assertRedirect();
        $this->assertSame([3333, 3333, 3334], $os->parcelas()->pluck('valor_centavos')->all());

        $this->plano($os, CalculadoraParcelas::PLANO_PARCELADO, ['num_parcelas' => 13])->assertSessionHasErrors('num_parcelas');
        $this->plano($os, CalculadoraParcelas::PLANO_PARCELADO)->assertSessionHasErrors('num_parcelas');
        $this->assertSame(3, $os->parcelas()->count());
    }

    public function test_plano_exige_orcamento_aprovado(): void
    {
        $os = OrdemServico::factory()->create(['loja_id' => $this->loja->id, 'cliente_id' => Cliente::factory()->create(['loja_id' => $this->loja->id])->id, 'status' => StatusOS::EM_CONSERTO]);
        Aparelho::factory()->create(['ordem_servico_id' => $os->id]);

        $this->plano($os, CalculadoraParcelas::PLANO_A_VISTA)->assertSessionHasErrors('plano');
        $this->assertSame(0, Parcela::query()->count());
    }

    public function test_pagamento_parcial_atualiza_saldo_e_bloqueia_overpay(): void
    {
        $os = $this->osAprovada(20000);

        $this->actingAs($this->dono)->post(route('os.pagamentos.store', $os), ['forma' => 'pix', 'valor' => '50,00'])->assertRedirect();
        $os->refresh();
        $this->assertSame(5000, $os->totalPagoCentavos());
        $this->assertSame(15000, $os->saldoRestanteCentavos());
        $this->assertSame(Pagamento::TIPO_ENTRADA, $os->pagamentos()->first()->tipo);
        $this->assertSame(5000, $os->valor_recebido_centavos);

        $this->actingAs($this->dono)->post(route('os.pagamentos.store', $os), ['forma' => 'pix', 'valor' => '150,01'])
            ->assertSessionHasErrors('valor');
        $this->actingAs($this->dono)->post(route('os.pagamentos.store', $os), ['forma' => 'pix', 'valor' => '0'])
            ->assertSessionHasErrors('valor');
        $this->assertSame(1, $os->pagamentos()->count());
    }

    public function test_baixa_por_parcela_usa_valor_da_parcela_e_nao_duplica(): void
    {
        $os = $this->osAprovada(20000);
        $this->plano($os, CalculadoraParcelas::PLANO_ENTRADA_50);
        $entrada = $os->parcelas()->first();

        $this->actingAs($this->dono)->post(route('os.pagamentos.store', $os), ['forma' => 'dinheiro', 'parcela_id' => $entrada->id])->assertRedirect();

        $this->assertSame(Parcela::STATUS_PAGA, $entrada->fresh()->status);
        $pg = $os->pagamentos()->firstOrFail();
        $this->assertSame(10000, $pg->valor_centavos);
        $this->assertSame($entrada->id, $pg->parcela_id);
        $this->assertSame(Pagamento::TIPO_ENTRADA, $pg->tipo);
        $this->assertSame(10000, $os->fresh()->saldoRestanteCentavos());

        $this->actingAs($this->dono)->post(route('os.pagamentos.store', $os), ['forma' => 'dinheiro', 'parcela_id' => $entrada->id])->assertSessionHasErrors('parcela');
        $this->assertSame(1, $os->pagamentos()->count());
    }

    public function test_parcela_de_outra_os_e_recusada(): void
    {
        $a = $this->osAprovada(10000);
        $b = $this->osAprovada(10000);
        $this->plano($b, CalculadoraParcelas::PLANO_A_VISTA);
        $parcelaB = $b->parcelas()->firstOrFail();

        $this->actingAs($this->dono)->post(route('os.pagamentos.store', $a), ['forma' => 'pix', 'parcela_id' => $parcelaB->id])->assertNotFound();
        $this->assertSame(0, Pagamento::query()->count());
    }

    public function test_entrega_com_saldo_pendente_exige_o_restante_no_ato(): void
    {
        $os = $this->osAprovada(20000);
        $this->actingAs($this->dono)->post(route('os.pagamentos.store', $os), ['forma' => 'pix', 'valor' => '50,00']);

        // valor menor que o saldo: bloqueia e não entrega
        $this->actingAs($this->dono)->post(route('os.entregar', $os), ['forma_pagamento' => 'pix', 'valor_recebido' => '10,00'])
            ->assertSessionHasErrors('valor_recebido');
        $this->assertSame(StatusOS::PRONTO, $os->fresh()->status);
        $this->assertSame(1, $os->pagamentos()->count());

        // sem forma: bloqueia
        $this->actingAs($this->dono)->post(route('os.entregar', $os), [])->assertSessionHasErrors('forma_pagamento');

        // restante exato: recebe e entrega num só passo
        $this->actingAs($this->dono)->post(route('os.entregar', $os), ['forma_pagamento' => 'dinheiro', 'valor_recebido' => '150,00'])->assertRedirect();
        $os->refresh();
        $this->assertSame(StatusOS::ENTREGUE, $os->status);
        $this->assertSame(20000, $os->valor_recebido_centavos);
        $this->assertSame(0, $os->saldoRestanteCentavos());
        $this->assertSame(Pagamento::TIPO_RESTO, $os->pagamentos()->orderByDesc('id')->first()->tipo);
    }

    public function test_transicao_direta_para_entregue_com_saldo_e_bloqueada(): void
    {
        $os = $this->osAprovada(20000);

        $this->actingAs($this->dono)->post(route('os.transicionar', $os), ['status' => StatusOS::ENTREGUE])->assertSessionHasErrors();
        $this->assertSame(StatusOS::PRONTO, $os->fresh()->status);
    }

    public function test_os_recusada_entrega_com_zero_sem_exigir_pagamento(): void
    {
        $os = OrdemServico::factory()->create([
            'loja_id' => $this->loja->id,
            'cliente_id' => Cliente::factory()->create(['loja_id' => $this->loja->id])->id,
            'status' => StatusOS::PRONTO,
        ]);
        Aparelho::factory()->create(['ordem_servico_id' => $os->id]);
        VersaoOrcamento::factory()->create(['ordem_servico_id' => $os->id, 'status' => VersaoOrcamento::STATUS_RECUSADO, 'total_centavos' => 30000]);

        $this->actingAs($this->dono)->post(route('os.entregar', $os), [])->assertRedirect();
        $os->refresh();
        $this->assertSame(StatusOS::ENTREGUE, $os->status);
        $this->assertSame(0, $os->valor_recebido_centavos);
        $this->assertSame(0, $os->pagamentos()->count());
    }

    public function test_estorno_exige_motivo_reabre_parcela_e_marca_recibo_cancelado(): void
    {
        $os = $this->osAprovada(20000);
        $this->plano($os, CalculadoraParcelas::PLANO_ENTRADA_50);
        $parcela = $os->parcelas()->first();
        $this->actingAs($this->dono)->post(route('os.pagamentos.store', $os), ['forma' => 'pix', 'parcela_id' => $parcela->id]);
        $pg = $os->pagamentos()->firstOrFail();

        $this->actingAs($this->dono)->post(route('os.pagamentos.cancelar', [$os, $pg]), ['motivo_cancelamento' => ''])->assertSessionHasErrors('motivo_cancelamento');
        $this->assertNull($pg->fresh()->cancelado_em);

        $this->actingAs($this->dono)->post(route('os.pagamentos.cancelar', [$os, $pg]), ['motivo_cancelamento' => 'Pix devolvido'])->assertRedirect();

        $pg->refresh();
        $this->assertNotNull($pg->cancelado_em);
        $this->assertSame('Pix devolvido', $pg->motivo_cancelamento);
        $this->assertSame(Parcela::STATUS_PENDENTE, $parcela->fresh()->status);
        $os->refresh();
        $this->assertSame(0, $os->totalPagoCentavos());
        $this->assertSame(20000, $os->saldoRestanteCentavos());
        $this->assertSame(1, Pagamento::query()->count(), 'o registro nunca é apagado');
        $evento = $os->eventos()->latest('id')->firstOrFail();
        $this->assertSame($this->dono->id, (int) $evento->usuario_id);
        $this->assertStringContainsString($pg->numeroReciboFormatado().' estornado (R$ 100,00). Motivo: Pix devolvido', (string) $evento->nota);

        $this->actingAs($this->dono)->post(route('os.pagamentos.cancelar', [$os, $pg]), ['motivo_cancelamento' => 'de novo'])->assertSessionHasErrors('pagamento');
    }

    public function test_so_o_dono_estorna_e_atendente_recebe_mas_tecnico_nao(): void
    {
        $os = $this->osAprovada(20000);
        $atendente = User::factory()->create(['loja_id' => $this->loja->id, 'papel' => User::PAPEL_ATENDENTE]);
        $tecnico = User::factory()->create(['loja_id' => $this->loja->id, 'papel' => User::PAPEL_TECNICO]);

        $this->actingAs($tecnico)->post(route('os.pagamentos.store', $os), ['forma' => 'pix', 'valor' => '10,00'])->assertForbidden();
        $this->actingAs($atendente)->post(route('os.pagamentos.store', $os), ['forma' => 'pix', 'valor' => '10,00'])->assertRedirect();
        $pg = $os->pagamentos()->firstOrFail();
        $this->actingAs($atendente)->post(route('os.pagamentos.cancelar', [$os, $pg]), ['motivo_cancelamento' => 'erro'])->assertForbidden();
        $this->assertNull($pg->fresh()->cancelado_em);
    }

    public function test_estorno_em_os_entregue_e_bloqueado(): void
    {
        $os = $this->osAprovada(20000);
        $this->actingAs($this->dono)->post(route('os.entregar', $os), ['forma_pagamento' => 'pix', 'valor_recebido' => '200,00'])->assertRedirect();
        $pg = $os->pagamentos()->firstOrFail();

        $this->actingAs($this->dono)->post(route('os.pagamentos.cancelar', [$os, $pg]), ['motivo_cancelamento' => 'engano'])->assertSessionHasErrors('pagamento');
        $this->assertNull($pg->fresh()->cancelado_em);
    }

    public function test_recibo_pdf_por_pagamento_e_cancelado(): void
    {
        $os = $this->osAprovada(20000);
        $this->actingAs($this->dono)->post(route('os.pagamentos.store', $os), ['forma' => 'pix', 'valor' => '50,00']);
        $pg = $os->pagamentos()->firstOrFail();

        $res = $this->actingAs($this->dono)->get(route('os.pagamentos.recibo', [$os, $pg]));
        $res->assertOk();
        $this->assertSame('application/pdf', $res->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $res->getContent());

        $this->actingAs($this->dono)->post(route('os.pagamentos.cancelar', [$os, $pg]), ['motivo_cancelamento' => 'erro de valor']);
        $this->actingAs($this->dono)->get(route('os.pagamentos.recibo', [$os, $pg]))->assertOk();

        $saldo = app(PagamentoService::class)->saldoNoRecibo($pg->fresh());
        $this->assertSame([20000, 5000, 15000], array_values($saldo), 'o recibo cancelado mantém os valores da emissão');
    }

    public function test_numeros_de_recibo_sao_sequenciais_por_loja(): void
    {
        $os = $this->osAprovada(20000);
        $this->actingAs($this->dono)->post(route('os.pagamentos.store', $os), ['forma' => 'pix', 'valor' => '10,00']);
        $this->actingAs($this->dono)->post(route('os.pagamentos.store', $os), ['forma' => 'pix', 'valor' => '10,00']);

        $this->assertSame(['REC-0001', 'REC-0002'], $os->pagamentos()->orderBy('id')->pluck('numero_recibo')->all());
    }

    public function test_acesso_por_loja_recibo_e_pagamento_de_outra_loja(): void
    {
        $outraLoja = Loja::factory()->create();
        $outroDono = User::factory()->create(['loja_id' => $outraLoja->id, 'papel' => User::PAPEL_DONO]);
        $os = $this->osAprovada(20000);
        $this->actingAs($this->dono)->post(route('os.pagamentos.store', $os), ['forma' => 'pix', 'valor' => '10,00']);
        $pg = $os->pagamentos()->firstOrFail();

        $this->actingAs($outroDono)->get(route('os.pagamentos.recibo', [$os, $pg]))->assertForbidden();
        $this->actingAs($outroDono)->post(route('os.pagamentos.store', $os), ['forma' => 'pix', 'valor' => '10,00'])->assertForbidden();
        $this->actingAs($outroDono)->post(route('os.pagamentos.cancelar', [$os, $pg]), ['motivo_cancelamento' => 'x1x'])->assertForbidden();

        // recibo de um pagamento que não é desta OS
        $outraOS = $this->osAprovada(5000);
        $this->actingAs($this->dono)->get(route('os.pagamentos.recibo', [$outraOS, $pg]))->assertNotFound();
    }

    public function test_a_receber_no_painel_e_relatorio_separa_vencido_e_a_vencer(): void
    {
        $os = $this->osAprovada(30000);
        $this->actingAs($this->dono)->post(route('os.pagamentos.plano', $os), [
            'plano' => CalculadoraParcelas::PLANO_PARCELADO,
            'num_parcelas' => 3,
            'primeiro_vencimento' => now()->subDays(10)->toDateString(),
        ])->assertRedirect();
        // parcelas: -10d (vencida), +20d, +50d -> só a 1ª vencida; nenhuma em 7 dias

        // OS entregue é quitada por definição: nunca entra no "A receber", mesmo sem pagamentos registrados.
        $this->osAprovada(25000, StatusOS::ENTREGUE);

        $res = $this->actingAs($this->dono)->get(route('painel'));
        $res->assertOk();
        $aReceber = $res->viewData('aReceber');
        $this->assertSame(30000, $aReceber['total_pendente_centavos']);
        $this->assertSame(10000, $aReceber['total_vencido_centavos']);
        $this->assertSame(1, $aReceber['parcelas_vencidas_count']);
        $this->assertSame(0, $aReceber['vencer_7_dias_centavos']);
        $res->assertSee('A receber');
        $res->assertSee('VENCIDA');

        $this->actingAs($this->dono)->get(route('relatorios.index'))->assertOk()->assertViewHas('aReceber');

        $csv = $this->actingAs($this->dono)->get(route('relatorios.csv'));
        $csv->assertOk();

        // a ficha mostra a parcela vencida com palavra e link de cobrança no WhatsApp
        $this->actingAs($this->dono)->get(route('os.show', $os))
            ->assertOk()->assertSee('Vencida')->assertSee('Cobrar no WhatsApp', false)->assertSee('wa.me/5511999990001', false);
    }

    public function test_csv_lista_pagamentos_do_mes_incluindo_cancelados(): void
    {
        $os = $this->osAprovada(20000);
        $this->actingAs($this->dono)->post(route('os.pagamentos.store', $os), ['forma' => 'pix', 'valor' => '40,00']);
        $this->actingAs($this->dono)->post(route('os.pagamentos.store', $os), ['forma' => 'dinheiro', 'valor' => '60,00']);
        $this->actingAs($this->dono)->post(route('os.pagamentos.cancelar', [$os, $os->pagamentos()->orderBy('id')->first()]), ['motivo_cancelamento' => 'duplicado']);

        $csv = $this->actingAs($this->dono)->get(route('relatorios.csv'))->streamedContent();
        $this->assertStringContainsString('REC-0001', $csv);
        $this->assertStringContainsString('Cancelado', $csv);
        $this->assertStringContainsString('R$ 60,00', $csv);

        $rel = $this->actingAs($this->dono)->get(route('relatorios.index'));
        $rel->assertViewHas('receitaMes', 6000);
    }

    public function test_termo_de_entrega_lista_todos_os_pagamentos(): void
    {
        $os = $this->osAprovada(20000);
        $this->actingAs($this->dono)->post(route('os.pagamentos.store', $os), ['forma' => 'pix', 'valor' => '50,00']);
        $this->actingAs($this->dono)->post(route('os.entregar', $os), ['forma_pagamento' => 'dinheiro', 'valor_recebido' => '150,00']);

        $this->actingAs($this->dono)->get(route('os.documentos.entrega', $os))->assertOk();

        $os->refresh()->load(['cliente', 'aparelho', 'loja', 'pagamentos']);
        $html = view('pdfs.entrega', ['os' => $os, 'loja' => $os->loja, 'verFinanceiro' => true])->render();
        foreach (['REC-0001', 'REC-0002', 'R$ 50,00', 'R$ 150,00', 'Total pago', 'R$ 200,00'] as $trecho) {
            $this->assertStringContainsString($trecho, $html);
        }

        $semFinanceiro = view('pdfs.entrega', ['os' => $os, 'loja' => $os->loja, 'verFinanceiro' => false])->render();
        $this->assertStringNotContainsString('REC-0001', $semFinanceiro);
        $this->assertStringNotContainsString('R$ 200,00', $semFinanceiro);
    }

    public function test_painel_do_tecnico_nao_expoe_financeiro(): void
    {
        $tecnico = User::factory()->create(['loja_id' => $this->loja->id, 'papel' => User::PAPEL_TECNICO]);
        $this->actingAs($tecnico)->get(route('painel'))->assertOk()->assertViewHas('aReceber', null)->assertDontSee('A receber');
    }
}
