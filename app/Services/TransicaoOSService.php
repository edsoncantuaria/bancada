<?php

namespace App\Services;

use App\Domain\OS\StatusOS;
use App\Domain\Pagamento\Moeda;
use App\Models\EventoOS;
use App\Models\OrdemServico;
use App\Models\Parcela;
use App\Models\User;
use App\Models\VersaoOrcamento;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class TransicaoOSService
{
    /** @var list<string> */
    private array $avisosEstoque = [];

    public function __construct(private readonly ?EstoquePecaService $estoque = null) {}

    /**
     * @return list<string>
     */
    public function ultimosAvisosEstoque(): array
    {
        return $this->avisosEstoque;
    }

    /**
     * @param  array<string, mixed>  $atributosExtras
     */
    public function transicionar(OrdemServico $os, string $para, ?User $usuario, ?string $nota = null, array $atributosExtras = []): OrdemServico
    {
        $this->avisosEstoque = [];
        $de = $os->status;
        $decideOrcamento = $de === StatusOS::AGUARDANDO_APROVACAO && in_array($para, [StatusOS::APROVADO, StatusOS::RECUSADO], true);

        // Sem usuário é o próprio cliente, pelo link público.
        if ($decideOrcamento && $usuario !== null) {
            Gate::forUser($usuario)->authorize('decidirOrcamento', $os);
        }

        if (! StatusOS::podeTransicionar($de, $para)) {
            throw ValidationException::withMessages([
                'status' => __('The order cannot move from ":from" to ":to".', ['from' => __(StatusOS::label($de)), 'to' => __(StatusOS::label($para))]),
            ]);
        }

        if (StatusOS::exigeMotivo($para) && blank($nota)) {
            throw ValidationException::withMessages([
                'motivo' => __('Enter the reason for the cancellation.'),
            ]);
        }

        // Trava v1: para marcar como 06 Pronto após conserto, os 6 testes finais do checklist de saída e o laudo são obrigatórios.
        if ($para === StatusOS::PRONTO && $de === StatusOS::EM_CONSERTO) {
            if (! $os->checklistSaidaCompleto()) {
                throw ValidationException::withMessages([
                    'checklist_saida' => __('Finish the 6 exit checklist tests before marking the order as ready.'),
                ]);
            }
            if (blank($os->laudo_tecnico)) {
                throw ValidationException::withMessages([
                    'laudo_tecnico' => __('Fill in the technical report before marking the order as ready.'),
                ]);
            }
        }

        // Trava de diagnóstico: orçamento só segue ao cliente com o diagnóstico técnico registrado.
        if ($para === StatusOS::AGUARDANDO_APROVACAO && blank($os->diagnostico_tecnico)) {
            throw ValidationException::withMessages([
                'diagnostico_tecnico' => __('Record the diagnosis before sending the quote to the customer.'),
            ]);
        }

        // Trava de quitação: não entrega OS com saldo pendente.
        if ($para === StatusOS::ENTREGUE && $os->saldoRestanteCentavos() > 0) {
            throw ValidationException::withMessages([
                'pagamento' => __('The order still has :amount outstanding. Record the remaining payment before confirming handover.', ['amount' => Moeda::formatar($os->saldoRestanteCentavos())]),
            ]);
        }

        // Dinheiro recebido não pode ficar numa OS cancelada: estorna antes.
        if ($para === StatusOS::CANCELADO && $os->totalPagoCentavos() > 0) {
            throw ValidationException::withMessages([
                'status' => $usuario?->can('receber', $os)
                    ? __('This order has :amount received. The owner must refund it under Payments before cancelling.', ['amount' => Moeda::formatar($os->totalPagoCentavos())])
                    : __('This order has a payment received. The owner must refund it under Payments before cancelling.'),
            ]);
        }

        return DB::transaction(function () use ($os, $de, $para, $usuario, $nota, $atributosExtras, $decideOrcamento): OrdemServico {
            // A decisão do orçamento acompanha o status, venha do link público ou do balcão.
            if ($decideOrcamento) {
                $versaoBalcao = $this->registrarDecisaoDoOrcamento($os, $para, $usuario);
                if ($versaoBalcao !== null && blank($nota)) {
                    $dadosNota = ['version' => $versaoBalcao->numero_versao, 'amount' => Moeda::formatar($versaoBalcao->total_centavos)];
                    $nota = $para === StatusOS::APROVADO
                        ? __('Quote v:version (:amount) approved by the customer, recorded at the front desk.', $dadosNota)
                        : __('Quote v:version (:amount) declined by the customer, recorded at the front desk.', $dadosNota);
                }
            }

            $dados = array_merge($atributosExtras, ['status' => $para]);

            if ($para === StatusOS::CANCELADO) {
                $dados['motivo_cancelamento'] = $nota;
                $os->parcelas()->where('status', Parcela::STATUS_PENDENTE)->update(['substituida_em' => now()]);
            }

            if ($para === StatusOS::ENTREGUE && ! isset($dados['entregue_em'])) {
                $dados['entregue_em'] = now();
            }

            $os->update($dados);

            EventoOS::query()->create([
                'ordem_servico_id' => $os->id,
                'usuario_id' => $usuario?->id,
                'de_status' => $de,
                'para_status' => $para,
                'nota' => $nota,
            ]);

            if ($para === StatusOS::APROVADO) {
                ($this->estoque ?? app(EstoquePecaService::class))->reservarParaOS($os, $usuario);
            }

            if ($para === StatusOS::PRONTO && $de === StatusOS::EM_CONSERTO) {
                $this->avisosEstoque = ($this->estoque ?? app(EstoquePecaService::class))->baixarAutomaticoAoPronto($os, $usuario);
            }

            return $os->refresh();
        });
    }

    /**
     * Marca a versão enviada como decidida pela equipe. Retorna null quando o link público já marcou.
     */
    private function registrarDecisaoDoOrcamento(OrdemServico $os, string $para, ?User $usuario): ?VersaoOrcamento
    {
        $decisao = $para === StatusOS::APROVADO ? VersaoOrcamento::STATUS_APROVADO : VersaoOrcamento::STATUS_RECUSADO;

        if ($os->versoesOrcamento()->where('status', $decisao)->exists()) {
            return null;
        }

        $versao = $os->versaoVigente();
        if ($versao === null) {
            if ($para === StatusOS::APROVADO) {
                throw ValidationException::withMessages([
                    'status' => __('Send the quote before approving it. For a free repair, send a quote of R$ 0,00.'),
                ]);
            }

            return null;
        }

        $versao->update(['status' => $decisao, 'decidido_em' => now(), 'decidido_por' => $usuario?->id]);
        $os->unsetRelation('versoesOrcamento');

        return $versao;
    }
}
