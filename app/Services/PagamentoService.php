<?php

namespace App\Services;

use App\Domain\OS\StatusOS;
use App\Domain\Pagamento\CalculadoraParcelas;
use App\Domain\Pagamento\Moeda;
use App\Models\EventoOS;
use App\Models\OrdemServico;
use App\Models\Pagamento;
use App\Models\Parcela;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class PagamentoService
{
    /**
     * Define ou redefine o plano de pagamento da OS, gerando as parcelas previstas para o saldo restante.
     *
     * @return Collection<int, Parcela>
     */
    public function definirPlano(
        OrdemServico $os,
        string $plano,
        int $numParcelas,
        CarbonInterface $primeiroVencimento,
        User $usuario,
    ): Collection {
        return DB::transaction(function () use ($os, $plano, $numParcelas, $primeiroVencimento, $usuario): Collection {
            $os = OrdemServico::query()->lockForUpdate()->findOrFail($os->id);

            if (in_array($os->status, [StatusOS::CANCELADO, StatusOS::RECUSADO, StatusOS::ENTREGUE], true)) {
                throw ValidationException::withMessages([
                    'plano' => __('A closed order cannot get a payment plan.'),
                ]);
            }

            if ($os->totalAPagarCentavos() <= 0) {
                throw ValidationException::withMessages([
                    'plano' => __('Approve a quote before setting a payment plan.'),
                ]);
            }

            $saldo = $os->saldoRestanteCentavos();
            if ($saldo <= 0) {
                throw ValidationException::withMessages([
                    'plano' => __('This order is already paid.'),
                ]);
            }

            $dataRestante = ($os->prazo_estimado !== null && $os->prazo_estimado->isAfter($primeiroVencimento))
                ? $os->prazo_estimado
                : $primeiroVencimento->copy()->addDays(7);

            try {
                $itens = CalculadoraParcelas::gerar($saldo, $plano, $numParcelas, $primeiroVencimento, $dataRestante);
            } catch (InvalidArgumentException $e) {
                throw ValidationException::withMessages(['plano' => __($e->getMessage())]);
            }

            // Nada é apagado: as parcelas abertas saem do plano e as pagas ficam, renumeradas.
            $os->parcelas()->where('status', Parcela::STATUS_PENDENTE)->update(['substituida_em' => now()]);

            $pagas = $os->parcelas()->get();
            $anteriores = $pagas->count();
            $total = $anteriores + count($itens);
            $jaRecebeu = $os->totalPagoCentavos() > 0;

            foreach ($pagas as $indice => $paga) {
                $paga->update(['numero' => $indice + 1, 'total_parcelas' => $total]);
            }

            $criadas = collect();
            foreach ($itens as $item) {
                // Depois do primeiro recebimento não existe mais "entrada" nem "à vista".
                $tipo = $item['tipo'];
                if ($jaRecebeu) {
                    $tipo = count($itens) === 1 ? Parcela::TIPO_RESTANTE : Parcela::TIPO_PARCELA;
                }

                $criadas->push(Parcela::query()->create([
                    'loja_id' => $os->loja_id,
                    'ordem_servico_id' => $os->id,
                    'numero' => $anteriores + $item['numero'],
                    'total_parcelas' => $total,
                    'tipo' => $tipo,
                    'valor_centavos' => $item['valor_centavos'],
                    'vencimento' => $item['vencimento'],
                    'status' => Parcela::STATUS_PENDENTE,
                ]));
            }

            $os->update([
                'plano_pagamento' => $plano,
                'plano_parcelas' => $total,
            ]);

            $descricaoPlano = match ($plano) {
                CalculadoraParcelas::PLANO_A_VISTA => __('Paid in full').' ('.Moeda::formatar($saldo).')',
                CalculadoraParcelas::PLANO_ENTRADA_50 => __('50% deposit + balance on handover').' ('.Moeda::formatar($saldo).')',
                default => __(':count interest-free instalments', ['count' => $numParcelas]).' ('.Moeda::formatar($saldo).')',
            };

            EventoOS::query()->create([
                'ordem_servico_id' => $os->id,
                'usuario_id' => $usuario->id,
                'de_status' => $os->status,
                'para_status' => $os->status,
                'nota' => __('Payment plan set: :plan.', ['plan' => $descricaoPlano]),
            ]);

            return $criadas;
        });
    }

    /**
     * Registra um pagamento (parcial, entrada, à vista, restante ou baixa de parcela).
     */
    public function registrarPagamento(
        OrdemServico $os,
        int $valorCentavos,
        string $forma,
        CarbonInterface $recebidoEm,
        User $usuario,
        ?string $observacao = null,
        ?Parcela $parcela = null,
    ): Pagamento {
        return DB::transaction(function () use ($os, $valorCentavos, $forma, $recebidoEm, $usuario, $observacao, $parcela): Pagamento {
            // Primeira instrução é uma escrita: serializa os recibos da loja (inclusive no SQLite).
            $this->travarLoja((int) $os->loja_id);
            $os = OrdemServico::query()->lockForUpdate()->findOrFail($os->id);

            if (in_array($os->status, [StatusOS::CANCELADO, StatusOS::RECUSADO], true)) {
                throw ValidationException::withMessages([
                    'valor' => __('Payments cannot be recorded on declined or cancelled orders.'),
                ]);
            }

            $totalAPagar = $os->totalAPagarCentavos();
            if ($totalAPagar <= 0) {
                throw ValidationException::withMessages([
                    'valor' => __('This order has no approved quote to receive payment against.'),
                ]);
            }

            $saldoRestante = $os->saldoRestanteCentavos();
            if ($saldoRestante <= 0) {
                throw ValidationException::withMessages([
                    'valor' => __('This order is already fully paid.'),
                ]);
            }

            $parcelaLocked = null;
            if ($parcela !== null) {
                $parcelaLocked = Parcela::query()->lockForUpdate()->findOrFail($parcela->id);
                if ((int) $parcelaLocked->ordem_servico_id !== (int) $os->id || $parcelaLocked->substituida_em !== null) {
                    throw ValidationException::withMessages(['parcela' => __('This instalment is not part of the current plan.')]);
                }
                if ($parcelaLocked->estaPaga()) {
                    throw ValidationException::withMessages(['parcela' => __('This instalment has already been paid.')]);
                }
                $valorCentavos = $parcelaLocked->valorAbertoCentavos();
            }

            if ($valorCentavos <= 0) {
                throw ValidationException::withMessages([
                    'valor' => __('Enter a payment amount greater than zero.'),
                ]);
            }

            if ($valorCentavos > $saldoRestante) {
                throw ValidationException::withMessages([
                    'valor' => __('The amount (:amount) is above the remaining balance of :balance.', ['amount' => Moeda::formatar($valorCentavos), 'balance' => Moeda::formatar($saldoRestante)]),
                ]);
            }

            $pagoAntes = $os->totalPagoCentavos();
            $tipo = $this->tipoDoPagamento($parcelaLocked, $pagoAntes, $valorCentavos >= $saldoRestante);

            $pagamento = Pagamento::query()->create([
                'loja_id' => $os->loja_id,
                'ordem_servico_id' => $os->id,
                'parcela_id' => $parcelaLocked?->id,
                'tipo' => $tipo,
                'numero_recibo' => $this->proximoNumeroRecibo((int) $os->loja_id),
                'forma' => $forma,
                'valor_centavos' => $valorCentavos,
                'recebido_em' => $recebidoEm->toDateString(),
                'observacao' => $observacao ? trim($observacao) : null,
                'created_by' => $usuario->id,
                'recibo_total_centavos' => $totalAPagar,
                'recibo_pago_centavos' => $pagoAntes + $valorCentavos,
                'recibo_saldo_centavos' => $saldoRestante - $valorCentavos,
            ]);

            $abatidas = $this->alocar($os, $pagamento, $parcelaLocked);
            if ($abatidas->isNotEmpty()) {
                $pagamento->update([
                    'parcela_id' => $abatidas->count() === 1 ? $abatidas->first()->id : null,
                    'rotulo_parcela' => mb_strimwidth($abatidas->map->rotuloCurto()->implode(', '), 0, 80, '…'),
                ]);
            }
            $this->sincronizarParcelas($os);

            $os->unsetRelation('pagamentos');
            $os->update([
                'valor_recebido_centavos' => $os->totalPagoCentavos(),
                'forma_pagamento' => $forma,
            ]);

            $detalheParcela = $pagamento->rotulo_parcela !== null ? ' ('.__('instalment :number', ['number' => $pagamento->rotulo_parcela]).')' : '';
            EventoOS::query()->create([
                'ordem_servico_id' => $os->id,
                'usuario_id' => $usuario->id,
                'de_status' => $os->status,
                'para_status' => $os->status,
                'nota' => __('Payment :receipt recorded: :amount via :method · :type:detail.', ['receipt' => $pagamento->numeroReciboFormatado(), 'amount' => Moeda::formatar($valorCentavos), 'method' => $pagamento->formaLabel(), 'type' => $pagamento->tipoLabel(), 'detail' => $detalheParcela]),
            ]);

            return $pagamento;
        }, 3);
    }

    /**
     * Estorna/cancela um pagamento sem apagá-lo, devolvendo o saldo e reabrindo a parcela vinculada.
     */
    public function cancelarPagamento(
        OrdemServico $os,
        Pagamento $pagamento,
        string $motivo,
        User $usuario,
    ): Pagamento {
        $motivo = trim($motivo);
        if ($motivo === '') {
            throw ValidationException::withMessages([
                'motivo_cancelamento' => __('Enter the reason for the refund.'),
            ]);
        }

        return DB::transaction(function () use ($os, $pagamento, $motivo, $usuario): Pagamento {
            $this->travarLoja((int) $os->loja_id);
            $os = OrdemServico::query()->lockForUpdate()->findOrFail($os->id);
            $pagamento = Pagamento::query()->lockForUpdate()->findOrFail($pagamento->id);

            if ((int) $pagamento->ordem_servico_id !== (int) $os->id) {
                throw ValidationException::withMessages(['pagamento' => __('This payment does not belong to the order.')]);
            }

            if ($pagamento->estaCancelado()) {
                throw ValidationException::withMessages(['pagamento' => __('This payment has already been cancelled.')]);
            }

            if ($os->status === StatusOS::ENTREGUE) {
                throw ValidationException::withMessages([
                    'pagamento' => __('The order was delivered, so it cannot be refunded: handover requires a zero balance. Reopen it under warranty if needed.'),
                ]);
            }

            $pagamento->update([
                'cancelado_em' => now(),
                'cancelado_por' => $usuario->id,
                'motivo_cancelamento' => $motivo,
            ]);

            // As alocações ficam registradas; o status das parcelas é derivado só dos pagamentos ativos.
            $this->sincronizarParcelas($os);
            $this->reporSaldoNoPlano($os, $pagamento);

            $os->unsetRelation('pagamentos');
            $totalPago = $os->totalPagoCentavos();
            $ultimaForma = $os->pagamentos()
                ->whereNull('cancelado_em')
                ->latest('id')
                ->value('forma');

            $os->update([
                'valor_recebido_centavos' => $totalPago,
                'forma_pagamento' => $ultimaForma,
            ]);

            EventoOS::query()->create([
                'ordem_servico_id' => $os->id,
                'usuario_id' => $usuario->id,
                'de_status' => $os->status,
                'para_status' => $os->status,
                'nota' => __('Payment :receipt refunded (:amount). Reason: :reason', ['receipt' => $pagamento->numeroReciboFormatado(), 'amount' => Moeda::formatar($pagamento->valor_centavos), 'reason' => $motivo]),
            ]);

            return $pagamento->refresh();
        });
    }

    /**
     * Situação da OS congelada na emissão do recibo (estornos posteriores não a alteram).
     *
     * @return array{total_os_centavos: int, pago_ate_este_centavos: int, saldo_apos_centavos: int}
     */
    public function saldoNoRecibo(Pagamento $pagamento): array
    {
        return [
            'total_os_centavos' => (int) $pagamento->recibo_total_centavos,
            'pago_ate_este_centavos' => (int) $pagamento->recibo_pago_centavos,
            'saldo_apos_centavos' => (int) $pagamento->recibo_saldo_centavos,
        ];
    }

    /**
     * Resumo "A receber" da loja para Painel e Relatórios.
     *
     * @return array{
     *   total_pendente_centavos: int,
     *   total_vencido_centavos: int,
     *   vencer_7_dias_centavos: int,
     *   parcelas_vencidas_count: int,
     *   parcelas_7_dias_count: int,
     *   ordens_pendentes: Collection<int, array{
     *     os: OrdemServico,
     *     total_centavos: int,
     *     pago_centavos: int,
     *     saldo_centavos: int,
     *     tem_vencida: bool,
     *     vencidas_count: int,
     *     proximo_vencimento: Carbon|null
     *   }>
     * }
     */
    public function resumoAReceber(int $lojaId): array
    {
        $hoje = now()->startOfDay();
        $em7Dias = $hoje->copy()->addDays(7);

        $ordens = OrdemServico::query()
            ->where('loja_id', $lojaId)
            // Entregue é quitada por definição (a entrega só aceita saldo zero); recusada/cancelada não tem cobrança.
            ->whereNotIn('status', [StatusOS::CANCELADO, StatusOS::RECUSADO, StatusOS::ENTREGUE])
            ->with(['cliente', 'aparelho', 'versoesOrcamento', 'pagamentos', 'parcelas.alocacoes.pagamento'])
            ->get();

        $totalPendente = 0;
        $totalVencido = 0;
        $vencer7Dias = 0;
        $parcelasVencidasCount = 0;
        $parcelas7DiasCount = 0;
        $ordensPendentes = [];

        foreach ($ordens as $os) {
            $total = $os->totalAPagarCentavos();
            if ($total <= 0) {
                continue;
            }
            $pago = $os->totalPagoCentavos();
            $saldo = max(0, $total - $pago);
            if ($saldo <= 0) {
                continue;
            }

            $totalPendente += $saldo;

            $pendentesParcelas = $os->parcelas
                ->where('status', Parcela::STATUS_PENDENTE)
                ->sortBy('vencimento')
                ->values();

            $vencidasDaOS = $pendentesParcelas->filter(fn (Parcela $p): bool => $p->estaVencida());
            $v7DaOS = $pendentesParcelas->filter(fn (Parcela $p): bool => ! $p->estaVencida() && $p->vencimento->lte($em7Dias));

            $totalVencido += (int) $vencidasDaOS->sum(fn (Parcela $p): int => $p->valorAbertoCentavos());
            $parcelasVencidasCount += $vencidasDaOS->count();
            $vencer7Dias += (int) $v7DaOS->sum(fn (Parcela $p): int => $p->valorAbertoCentavos());
            $parcelas7DiasCount += $v7DaOS->count();

            $proximoVenc = $pendentesParcelas->first()?->vencimento;

            $ordensPendentes[] = [
                'os' => $os,
                'total_centavos' => $total,
                'pago_centavos' => $pago,
                'saldo_centavos' => $saldo,
                'tem_vencida' => $vencidasDaOS->isNotEmpty(),
                'vencidas_count' => $vencidasDaOS->count(),
                'proximo_vencimento' => $proximoVenc,
            ];
        }

        $listaOrdenada = collect($ordensPendentes)
            ->sortBy(function (array $item): string {
                $prio = $item['tem_vencida'] ? '0' : '1';
                $data = $item['proximo_vencimento']?->format('Y-m-d') ?? '9999-12-31';

                return $prio.'-'.$data.'-'.str_pad((string) $item['os']->numero, 8, '0', STR_PAD_LEFT);
            })
            ->values();

        return [
            'total_pendente_centavos' => $totalPendente,
            'total_vencido_centavos' => $totalVencido,
            'vencer_7_dias_centavos' => $vencer7Dias,
            'parcelas_vencidas_count' => $parcelasVencidasCount,
            'parcelas_7_dias_count' => $parcelas7DiasCount,
            'ordens_pendentes' => $listaOrdenada,
        ];
    }

    private function tipoDoPagamento(?Parcela $parcela, int $pagoAntes, bool $quita): string
    {
        if ($parcela !== null) {
            return match ($parcela->tipo) {
                Parcela::TIPO_ENTRADA => Pagamento::TIPO_ENTRADA,
                Parcela::TIPO_RESTANTE => Pagamento::TIPO_RESTO,
                Parcela::TIPO_A_VISTA => Pagamento::TIPO_A_VISTA,
                default => Pagamento::TIPO_PARCELA,
            };
        }

        if ($quita) {
            return $pagoAntes === 0 ? Pagamento::TIPO_A_VISTA : Pagamento::TIPO_RESTO;
        }

        return $pagoAntes === 0 ? Pagamento::TIPO_ENTRADA : Pagamento::TIPO_PARCIAL;
    }

    /**
     * Distribui o pagamento na parcela escolhida ou, se avulso, nas abertas mais antigas.
     * O valor previsto das parcelas nunca muda.
     *
     * @return Collection<int, Parcela>
     */
    private function alocar(OrdemServico $os, Pagamento $pagamento, ?Parcela $escolhida): Collection
    {
        $alvos = $escolhida !== null
            ? collect([$escolhida])
            : $os->parcelas()->where('status', Parcela::STATUS_PENDENTE)->get();

        $resta = $pagamento->valor_centavos;
        $abatidas = collect();

        foreach ($alvos as $parcela) {
            $parcela->unsetRelation('alocacoes');
            $parte = min($resta, $parcela->valorAbertoCentavos());
            if ($parte <= 0) {
                continue;
            }

            $pagamento->alocacoes()->create(['parcela_id' => $parcela->id, 'valor_centavos' => $parte]);
            $abatidas->push($parcela);
            $resta -= $parte;
        }

        return $abatidas;
    }

    private function sincronizarParcelas(OrdemServico $os): void
    {
        foreach ($os->parcelas()->with('alocacoes.pagamento')->get() as $parcela) {
            $paga = $parcela->valorAbertoCentavos() === 0;
            $ultima = $parcela->alocacoes
                ->filter(fn ($a): bool => ! $a->pagamento->estaCancelado())
                ->max(fn ($a): string => $a->pagamento->recebido_em->toDateString());

            $parcela->update([
                'status' => $paga ? Parcela::STATUS_PAGA : Parcela::STATUS_PENDENTE,
                'pago_em' => $paga ? $ultima : null,
            ]);
        }
    }

    /**
     * Se o estorno atingiu uma parcela de plano já refeito, o valor voltaria ao saldo sem
     * parcela que o cobre: cria a reposição para a soma do plano continuar fechando.
     */
    private function reporSaldoNoPlano(OrdemServico $os, Pagamento $estornado): void
    {
        $ativas = $os->parcelas()->with('alocacoes.pagamento')->get();
        if ($ativas->isEmpty()) {
            return;
        }

        $os->unsetRelation('pagamentos');
        $falta = $os->saldoRestanteCentavos() - (int) $ativas->sum(fn (Parcela $p): int => $p->valorAbertoCentavos());
        if ($falta <= 0) {
            return;
        }

        $original = $estornado->alocacoes()->with('parcela')->first()?->parcela;
        $total = $ativas->count() + 1;
        $os->parcelas()->update(['total_parcelas' => $total]);

        Parcela::query()->create([
            'loja_id' => $os->loja_id,
            'ordem_servico_id' => $os->id,
            'numero' => $total,
            'total_parcelas' => $total,
            'tipo' => Parcela::TIPO_REPOSICAO,
            'valor_centavos' => $falta,
            'vencimento' => $original !== null ? $original->vencimento : now()->startOfDay(),
            'status' => Parcela::STATUS_PENDENTE,
        ]);
        $os->update(['plano_parcelas' => $total]);
    }

    private function travarLoja(int $lojaId): void
    {
        DB::table('lojas')->where('id', $lojaId)->increment('ultimo_recibo', 0);
    }

    /** Contador por loja; pula números que já existam (dados importados ou de demonstração). */
    private function proximoNumeroRecibo(int $lojaId): string
    {
        while (true) {
            DB::table('lojas')->where('id', $lojaId)->increment('ultimo_recibo');
            $seq = (int) DB::table('lojas')->where('id', $lojaId)->value('ultimo_recibo');
            $codigo = 'REC-'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);

            if (! Pagamento::query()->where('loja_id', $lojaId)->where('numero_recibo', $codigo)->exists()) {
                return $codigo;
            }
        }
    }
}
