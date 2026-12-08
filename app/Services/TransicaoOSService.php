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
                'status' => 'Não é possível mover a OS de "'.StatusOS::label($de).'" para "'.StatusOS::label($para).'".',
            ]);
        }

        if (StatusOS::exigeMotivo($para) && blank($nota)) {
            throw ValidationException::withMessages([
                'motivo' => 'Informe o motivo do cancelamento.',
            ]);
        }

        // Trava v1: para marcar como 06 Pronto após conserto, os 6 testes finais do checklist de saída e o laudo são obrigatórios.
        if ($para === StatusOS::PRONTO && $de === StatusOS::EM_CONSERTO) {
            if (! $os->checklistSaidaCompleto()) {
                throw ValidationException::withMessages([
                    'checklist_saida' => 'Conclua os 6 testes do checklist de saída antes de marcar a OS como Pronto.',
                ]);
            }
            if (blank($os->laudo_tecnico)) {
                throw ValidationException::withMessages([
                    'laudo_tecnico' => 'Preencha o laudo técnico antes de marcar a OS como Pronto.',
                ]);
            }
        }

        // Trava de diagnóstico: orçamento só segue ao cliente com o diagnóstico técnico registrado.
        if ($para === StatusOS::AGUARDANDO_APROVACAO && blank($os->diagnostico_tecnico)) {
            throw ValidationException::withMessages([
                'diagnostico_tecnico' => 'Registre o diagnóstico técnico na ficha antes de enviar o orçamento ao cliente.',
            ]);
        }

        // Trava de quitação: não entrega OS com saldo pendente.
        if ($para === StatusOS::ENTREGUE && $os->saldoRestanteCentavos() > 0) {
            throw ValidationException::withMessages([
                'pagamento' => 'Não é possível entregar a OS com saldo pendente de '.Moeda::formatar($os->saldoRestanteCentavos()).'. Registre o pagamento restante antes de confirmar a entrega.',
            ]);
        }

        // Dinheiro recebido não pode ficar numa OS cancelada: estorna antes.
        if ($para === StatusOS::CANCELADO && $os->totalPagoCentavos() > 0) {
            $valor = $usuario?->can('receber', $os) ? ' de '.Moeda::formatar($os->totalPagoCentavos()) : '';
            throw ValidationException::withMessages([
                'status' => "Esta OS tem pagamento recebido{$valor}. O dono precisa estornar em Pagamentos antes de cancelar.",
            ]);
        }

        return DB::transaction(function () use ($os, $de, $para, $usuario, $nota, $atributosExtras, $decideOrcamento): OrdemServico {
            // A decisão do orçamento acompanha o status, venha do link público ou do balcão.
            if ($decideOrcamento) {
                $versaoBalcao = $this->registrarDecisaoDoOrcamento($os, $para, $usuario);
                if ($versaoBalcao !== null && blank($nota)) {
                    $nota = 'Orçamento v'.$versaoBalcao->numero_versao.' ('.Moeda::formatar($versaoBalcao->total_centavos).') '
                        .($para === StatusOS::APROVADO ? 'aprovado' : 'recusado').' pelo cliente, registrado no balcão.';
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
                    'status' => 'Envie o orçamento antes de aprovar. Para conserto sem custo, envie um orçamento de R$ 0,00.',
                ]);
            }

            return null;
        }

        $versao->update(['status' => $decisao, 'decidido_em' => now(), 'decidido_por' => $usuario?->id]);
        $os->unsetRelation('versoesOrcamento');

        return $versao;
    }
}
