<?php

namespace Tests\Feature;

use App\Domain\OS\StatusOS;
use App\Domain\Pagamento\CalculadoraParcelas;
use App\Models\Aparelho;
use App\Models\Cliente;
use App\Models\ItemOrcamento;
use App\Models\Loja;
use App\Models\MovimentacaoPeca;
use App\Models\OrdemServico;
use App\Models\Pagamento;
use App\Models\Parcela;
use App\Models\Peca;
use App\Models\User;
use App\Models\VersaoOrcamento;
use App\Services\PagamentoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Casos reproduzidos na revisão independente de 2026-12-08. */
class CorrecoesRevisaoTest extends TestCase
{
    use RefreshDatabase;

    private Loja $loja;

    private User $dono;

    protected function setUp(): void
    {
        parent::setUp();
        $this->loja = Loja::factory()->create();
        $this->dono = $this->usuario(User::PAPEL_DONO);
    }

    private function usuario(string $papel, ?Loja $loja = null): User
    {
        return User::factory()->create(['loja_id' => ($loja ?? $this->loja)->id, 'papel' => $papel]);
    }

    private function os(string $status = StatusOS::PRONTO, ?string $statusVersao = VersaoOrcamento::STATUS_APROVADO, int $total = 30000): OrdemServico
    {
        $os = OrdemServico::factory()->create([
            'loja_id' => $this->loja->id,
            'cliente_id' => Cliente::factory()->create(['loja_id' => $this->loja->id])->id,
            'status' => $status,
            'diagnostico_tecnico' => 'Diagnóstico de teste.',
        ]);
        Aparelho::factory()->create(['ordem_servico_id' => $os->id]);

        if ($statusVersao !== null) {
            VersaoOrcamento::factory()->create([
                'ordem_servico_id' => $os->id,
                'status' => $statusVersao,
                'subtotal_centavos' => $total,
                'total_centavos' => $total,
            ]);
        }

        return $os->fresh();
    }

    private function mover(OrdemServico $os, string $status, ?User $usuario = null, array $extra = [])
    {
        return $this->actingAs($usuario ?? $this->dono)->post(route('os.transicionar', $os), $extra + ['status' => $status]);
    }

    private function pagar(OrdemServico $os, ?string $valor = null, ?Parcela $parcela = null, array $extra = [])
    {
        return $this->actingAs($this->dono)->post(route('os.pagamentos.store', $os), $extra + array_filter([
            'forma' => 'pix', 'valor' => $valor, 'parcela_id' => $parcela?->id,
        ]));
    }

    private function parcelar(OrdemServico $os, int $n = 3, string $plano = CalculadoraParcelas::PLANO_PARCELADO)
    {
        return $this->actingAs($this->dono)->post(route('os.pagamentos.plano', $os), [
            'plano' => $plano, 'num_parcelas' => $n, 'primeiro_vencimento' => now()->toDateString(),
        ]);
    }

    private function estornar(OrdemServico $os, Pagamento $pg)
    {
        return $this->actingAs($this->dono)->post(route('os.pagamentos.cancelar', [$os, $pg]), ['motivo_cancelamento' => 'erro']);
    }

    private function resumoParcelas(OrdemServico $os): array
    {
        return $os->parcelas()->get()->map(fn (Parcela $p): array => [$p->rotuloCurto(), $p->valor_centavos, $p->status])->all();
    }

    // ── B1 ───────────────────────────────────────────────────────────────

    public function test_b1_aprovacao_no_balcao_marca_versao_reserva_peca_e_cobra_na_entrega(): void
    {
        $os = $this->os(StatusOS::AGUARDANDO_APROVACAO, VersaoOrcamento::STATUS_ENVIADO);
        $peca = Peca::query()->create(['loja_id' => $this->loja->id, 'sku' => 'P1', 'nome' => 'Tela', 'saldo' => 3, 'minimo' => 0, 'custo_centavos' => 0, 'venda_centavos' => 0]);
        $versao = $os->versoesOrcamento()->firstOrFail();
        ItemOrcamento::query()->create(['versao_orcamento_id' => $versao->id, 'peca_id' => $peca->id, 'tipo' => 'peca', 'descricao' => 'Tela', 'quantidade' => 1, 'valor_unitario_centavos' => 30000]);
        $atendente = $this->usuario(User::PAPEL_ATENDENTE);

        $this->mover($os, StatusOS::APROVADO, $atendente)->assertSessionHasNoErrors();

        $versao->refresh();
        $this->assertSame(VersaoOrcamento::STATUS_APROVADO, $versao->status);
        $this->assertSame($atendente->id, (int) $versao->decidido_por);
        $this->assertNotNull($versao->decidido_em);
        $this->assertSame(30000, $os->fresh()->saldoRestanteCentavos());
        $this->assertTrue(MovimentacaoPeca::query()->where('ordem_servico_id', $os->id)->where('tipo', MovimentacaoPeca::TIPO_RESERVA)->exists());
        $this->assertStringContainsString('registrado no balcão', (string) $os->eventos()->latest('id')->value('nota'));

        $this->mover($os->fresh(), StatusOS::EM_CONSERTO);
        $os->refresh()->update(['checklist_saida' => array_fill_keys(array_keys(OrdemServico::CHECKLIST_SAIDA_OPCOES), true), 'laudo_tecnico' => 'ok']);
        $this->mover($os->fresh(), StatusOS::PRONTO);
        $this->actingAs($this->dono)->post(route('os.entregar', $os), [])->assertSessionHasErrors('forma_pagamento');
        $this->assertSame(StatusOS::PRONTO, $os->fresh()->status);
    }

    public function test_b1_aprovacao_sem_orcamento_enviado_e_recusada(): void
    {
        foreach ([null, VersaoOrcamento::STATUS_RASCUNHO] as $statusVersao) {
            $os = $this->os(StatusOS::AGUARDANDO_APROVACAO, $statusVersao);

            $this->mover($os, StatusOS::APROVADO)->assertSessionHasErrors('status');
            $this->assertSame(StatusOS::AGUARDANDO_APROVACAO, $os->fresh()->status);
        }
    }

    public function test_b1_recusa_no_balcao_marca_a_versao_como_recusada(): void
    {
        $os = $this->os(StatusOS::AGUARDANDO_APROVACAO, VersaoOrcamento::STATUS_ENVIADO);

        $this->mover($os, StatusOS::RECUSADO)->assertSessionHasNoErrors();

        $this->assertSame(VersaoOrcamento::STATUS_RECUSADO, $os->versoesOrcamento()->firstOrFail()->status);
    }

    public function test_b1_migracao_corrige_os_aberta_aprovada_por_fora(): void
    {
        $afetada = $this->os(StatusOS::PRONTO, VersaoOrcamento::STATUS_ENVIADO);
        $entregue = $this->os(StatusOS::ENTREGUE, VersaoOrcamento::STATUS_ENVIADO);
        foreach ([$afetada, $entregue] as $os) {
            $os->eventos()->create(['usuario_id' => $this->dono->id, 'de_status' => StatusOS::AGUARDANDO_APROVACAO, 'para_status' => StatusOS::APROVADO]);
        }

        $migration = require database_path('migrations/2026_12_08_000004_alocacoes_recibo_e_aprovacao_balcao.php');
        (new \ReflectionMethod($migration, 'aprovarVersoesDeAprovacoesManuais'))->invoke($migration);

        $this->assertSame(30000, $afetada->fresh()->saldoRestanteCentavos());
        $this->assertSame($this->dono->id, (int) $afetada->versoesOrcamento()->firstOrFail()->decidido_por);
        $this->assertSame(VersaoOrcamento::STATUS_ENVIADO, $entregue->versoesOrcamento()->firstOrFail()->status);
    }

    // ── B2 ───────────────────────────────────────────────────────────────

    public function test_b2_reabertura_por_garantia_de_outra_loja_e_proibida(): void
    {
        $os = $this->os(StatusOS::ENTREGUE);
        $intruso = $this->usuario(User::PAPEL_DONO, Loja::factory()->create());

        $this->actingAs($intruso)->post(route('os.garantia', $os))->assertForbidden();

        $this->assertSame(0, OrdemServico::query()->where('os_original_id', $os->id)->count());
    }

    // ── A1 / A2 ──────────────────────────────────────────────────────────

    public function test_a1_estorno_de_avulso_que_quitou_reabre_todas_as_parcelas(): void
    {
        $os = $this->os();
        $this->parcelar($os);
        $this->pagar($os, '300,00');
        $this->assertSame(['paga', 'paga', 'paga'], $os->parcelas()->pluck('status')->all());

        $this->estornar($os, $os->pagamentos()->firstOrFail());

        $this->assertSame([['1/3', 10000, 'pendente'], ['2/3', 10000, 'pendente'], ['3/3', 10000, 'pendente']], $this->resumoParcelas($os));
    }

    public function test_a2_avulso_parcial_aloca_sem_alterar_o_previsto_e_o_estorno_restaura(): void
    {
        $os = $this->os();
        $this->parcelar($os);
        $this->pagar($os, '150,00');

        $this->assertSame([['1/3', 10000, 'paga'], ['2/3', 10000, 'pendente'], ['3/3', 10000, 'pendente']], $this->resumoParcelas($os));
        $this->assertSame([0, 5000, 10000], $os->parcelas()->get()->map->valorAbertoCentavos()->all());
        $pg = $os->pagamentos()->firstOrFail();
        $this->assertSame('1/3, 2/3', $pg->rotulo_parcela);

        // A baixa da parcela parcialmente paga cobra só o que falta.
        $this->pagar($os, null, $os->parcelas()->get()[1]);
        $this->assertSame(5000, $os->pagamentos()->latest('id')->firstOrFail()->valor_centavos);

        $this->estornar($os, $pg);
        $this->assertSame([10000, 5000, 10000], $os->parcelas()->get()->map->valorAbertoCentavos()->all());
        $this->assertSame(25000, $os->fresh()->saldoRestanteCentavos());
        $this->assertSame('1/3, 2/3', $pg->fresh()->rotulo_parcela);
    }

    public function test_a2_estorno_depois_de_refazer_o_plano_repoe_o_valor(): void
    {
        $os = $this->os();
        $this->parcelar($os);
        $this->pagar($os, '50,00');
        $pg = $os->pagamentos()->firstOrFail();
        $this->parcelar($os, 2);

        $this->estornar($os, $pg);

        $abertas = $os->parcelas()->get();
        $this->assertSame(30000, (int) $abertas->sum(fn (Parcela $p): int => $p->valorAbertoCentavos()));
        $this->assertSame(Parcela::TIPO_REPOSICAO, $abertas->last()->tipo);
        $this->assertSame('1/3', $pg->fresh()->rotulo_parcela);
        $this->assertNotNull($pg->fresh()->parcela_id, 'o recibo não perde o vínculo com a parcela substituída');
    }

    // ── A3 ───────────────────────────────────────────────────────────────

    public function test_a3_cancelar_com_pagamento_ativo_e_bloqueado_ate_estornar(): void
    {
        $os = $this->os();
        $this->parcelar($os);
        $this->pagar($os, '100,00');

        $this->mover($os, StatusOS::CANCELADO, null, ['motivo' => 'desistiu'])->assertSessionHasErrors('status');
        $this->assertSame(StatusOS::PRONTO, $os->fresh()->status);

        $this->estornar($os, $os->pagamentos()->firstOrFail());
        $this->mover($os->fresh(), StatusOS::CANCELADO, null, ['motivo' => 'desistiu'])->assertSessionHasNoErrors();

        $this->assertSame(StatusOS::CANCELADO, $os->fresh()->status);
        $this->actingAs($this->dono)->get(route('os.show', $os))->assertSee('Recibo em PDF');
    }

    public function test_a3_os_ja_cancelada_com_dinheiro_mostra_estorno_e_recibo(): void
    {
        $os = $this->os();
        $this->pagar($os, '100,00');
        $os->update(['status' => StatusOS::CANCELADO]);

        $this->actingAs($this->dono)->get(route('os.show', $os))
            ->assertSee('A estornar R$ 100,00')->assertSee('Estornar')->assertSee('Recibo em PDF');
    }

    // ── M1 / M5 ──────────────────────────────────────────────────────────

    public function test_m1_rota_de_status_nao_entrega_a_os(): void
    {
        $os = $this->os(StatusOS::PRONTO, null);

        $this->mover($os, StatusOS::ENTREGUE, $this->usuario(User::PAPEL_TECNICO))->assertSessionHasErrors('status');
        $this->mover($os, StatusOS::ENTREGUE)->assertSessionHasErrors('status');

        $this->assertSame(StatusOS::PRONTO, $os->fresh()->status);
    }

    public function test_m5_tecnico_nao_ve_financeiro_na_ficha_nem_no_recibo(): void
    {
        $os = $this->os();
        $this->pagar($os, '100,00');
        $tecnico = $this->usuario(User::PAPEL_TECNICO);
        $this->flushSession(); // descarta o aviso do pagamento feito pelo dono

        $this->actingAs($tecnico)->get(route('os.show', $os))->assertOk()
            ->assertDontSee('id="pagamentos"', false)->assertDontSee('REC-0001')->assertDontSee('FALTA R$');
        $this->actingAs($tecnico)->get(route('os.pagamentos.recibo', [$os, $os->pagamentos()->firstOrFail()]))->assertForbidden();
        $this->actingAs($this->usuario(User::PAPEL_ATENDENTE))->get(route('os.show', $os))->assertSee('REC-0001');
    }

    // ── M2 / M3 ──────────────────────────────────────────────────────────

    public function test_m2_refazer_plano_continua_a_numeracao(): void
    {
        $os = $this->os();
        $this->parcelar($os);
        $this->pagar($os, null, $os->parcelas()->firstOrFail());
        $this->parcelar($os);

        $this->assertSame(['1/4', '2/4', '3/4', '4/4'], $os->parcelas()->get()->map->rotuloCurto()->all());
        $this->assertSame('1/3', $os->pagamentos()->firstOrFail()->rotulo_parcela);

        $this->parcelar($os, 0, CalculadoraParcelas::PLANO_ENTRADA_50);
        $this->assertSame([Parcela::TIPO_PARCELA], $os->parcelas()->where('status', Parcela::STATUS_PENDENTE)->pluck('tipo')->unique()->values()->all());
    }

    public function test_m3_recibo_usa_contador_da_loja_pula_numero_ocupado_e_nao_gasta_em_falha(): void
    {
        $a = $this->os();
        $b = $this->os();

        $this->pagar($a, '10,00');
        $this->pagar($a, '9999,00')->assertSessionHasErrors('valor');
        $this->pagar($b, '10,00');
        $this->assertSame(['REC-0001', 'REC-0002'], Pagamento::query()->orderBy('id')->pluck('numero_recibo')->all());

        // Contador atrasado (outra escrita já usou o número): não estoura o índice único.
        DB::table('lojas')->where('id', $this->loja->id)->update(['ultimo_recibo' => 0]);
        $this->pagar($b, '10,00')->assertSessionHasNoErrors();
        $this->assertSame('REC-0003', Pagamento::query()->latest('id')->value('numero_recibo'));
    }

    // ── Baixos ───────────────────────────────────────────────────────────

    public function test_rotulo_do_avulso_considera_se_quitou(): void
    {
        $a = $this->os();
        $this->pagar($a, '300,00');
        $b = $this->os();
        $this->pagar($b, '100,00');
        $this->pagar($b, '200,00');

        $this->assertSame(Pagamento::TIPO_A_VISTA, $a->pagamentos()->firstOrFail()->tipo);
        $this->assertSame([Pagamento::TIPO_ENTRADA, Pagamento::TIPO_RESTO], $b->pagamentos()->orderBy('id')->pluck('tipo')->all());
    }

    public function test_recibo_e_imutavel_depois_de_estornar_o_anterior(): void
    {
        $os = $this->os();
        $this->pagar($os, '100,00');
        $this->pagar($os, '50,00');
        [$primeiro, $segundo] = $os->pagamentos()->orderBy('id')->get()->all();

        $this->estornar($os, $primeiro);

        $this->assertSame([30000, 15000, 15000], array_values(app(PagamentoService::class)->saldoNoRecibo($segundo->fresh())));
    }

    public function test_checklist_e_laudo_travam_depois_de_pronto_mas_a_mensagem_nao(): void
    {
        $completo = array_fill_keys(array_keys(OrdemServico::CHECKLIST_SAIDA_OPCOES), true);
        $os = $this->os();
        $os->update(['checklist_saida' => $completo, 'laudo_tecnico' => 'Conferido.']);

        $this->actingAs($this->dono)->post(route('os.laudo.salvar', $os), ['checklist_saida' => ['liga_normal' => 0]])
            ->assertSessionHasErrors('checklist_saida');
        $this->actingAs($this->dono)->post(route('os.laudo.salvar', $os), ['mensagem_ao_cliente' => 'Pode retirar.'])
            ->assertSessionHasNoErrors();

        $os->refresh();
        $this->assertSame($completo, $os->checklist_saida);
        $this->assertSame('Conferido.', $os->laudo_tecnico);
        $this->assertSame('Pode retirar.', $os->mensagem_ao_cliente);
    }

    public function test_datas_fora_do_intervalo_sao_recusadas(): void
    {
        $os = $this->os();

        $this->pagar($os, '10,00', null, ['recebido_em' => $os->created_at->subDay()->toDateString()])->assertSessionHasErrors('recebido_em');

        foreach ([now()->subYears(2), now()->addYears(2)] as $data) {
            $this->actingAs($this->dono)->post(route('os.pagamentos.plano', $os), ['plano' => CalculadoraParcelas::PLANO_A_VISTA, 'primeiro_vencimento' => $data->toDateString()])
                ->assertSessionHasErrors('primeiro_vencimento');
        }
    }
}
