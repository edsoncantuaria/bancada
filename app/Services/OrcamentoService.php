<?php

namespace App\Services;

use App\Domain\OS\CalculadoraOrcamento;
use App\Domain\OS\StatusOS;
use App\Models\OrdemServico;
use App\Models\User;
use App\Models\VersaoOrcamento;
use App\Support\LinkAssinado;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrcamentoService
{
    public function __construct(private readonly TransicaoOSService $transicao) {}

    /**
     * @param  list<array{tipo: string, descricao: string, quantidade: int, valor_unitario_centavos: int, custo_centavos: int|null, peca_id?: int|null}>  $itens
     */
    public function salvarRascunho(
        OrdemServico $os,
        array $itens,
        ?string $descontoTipo,
        int $descontoValor,
        ?int $garantiaDias,
        ?int $prazoEntregaDias,
        ?string $observacoes,
    ): VersaoOrcamento {
        if (! $os->podeOrcar()) {
            throw ValidationException::withMessages([
                'orcamento' => __('A quote can only be created or changed while the order is received, in diagnosis or awaiting approval.'),
            ]);
        }

        return DB::transaction(function () use ($os, $itens, $descontoTipo, $descontoValor, $garantiaDias, $prazoEntregaDias, $observacoes): VersaoOrcamento {
            $this->invalidarVersoesVigentes($os);

            $numeroVersao = ((int) $os->versoesOrcamento()->max('numero_versao')) + 1;
            $totais = CalculadoraOrcamento::calcular($itens, $descontoTipo, $descontoValor);

            $versao = VersaoOrcamento::query()->create([
                'ordem_servico_id' => $os->id,
                'numero_versao' => $numeroVersao,
                'status' => VersaoOrcamento::STATUS_RASCUNHO,
                'subtotal_centavos' => $totais['subtotal_centavos'],
                'desconto_tipo' => $descontoTipo,
                'desconto_valor' => $descontoValor,
                'total_centavos' => $totais['total_centavos'],
                'garantia_dias' => $garantiaDias,
                'prazo_entrega_dias' => $prazoEntregaDias,
                'observacoes' => $observacoes,
            ]);

            foreach ($itens as $item) {
                $versao->itens()->create([
                    'peca_id' => $item['peca_id'] ?? null,
                    'tipo' => $item['tipo'],
                    'descricao' => $item['descricao'],
                    'quantidade' => (int) $item['quantidade'],
                    'valor_unitario_centavos' => (int) $item['valor_unitario_centavos'],
                    'custo_centavos' => $item['custo_centavos'] !== null ? (int) $item['custo_centavos'] : null,
                ]);
            }

            return $versao->load('itens');
        });
    }

    public function enviar(VersaoOrcamento $versao, User $usuario): VersaoOrcamento
    {
        $os = $versao->ordemServico;

        if ($versao->status !== VersaoOrcamento::STATUS_RASCUNHO) {
            throw ValidationException::withMessages(['orcamento' => __('Only a draft can be sent.')]);
        }

        if ($versao->itens()->count() === 0) {
            throw ValidationException::withMessages(['orcamento' => __('Add at least one item to the quote before sending it.')]);
        }

        $validadeDias = $os->loja->validade_orcamento_dias ?: 7;

        return DB::transaction(function () use ($os, $versao, $usuario, $validadeDias): VersaoOrcamento {
            $token = LinkAssinado::gerar(LinkAssinado::ORCAMENTO);
            $this->invalidarVersoesVigentes($os, $versao->id);

            $versao->update([
                'status' => VersaoOrcamento::STATUS_ENVIADO,
                'token_publico' => LinkAssinado::hash($token),
                'token_publico_cifrado' => $token,
                'token_expira_em' => now()->addDays($validadeDias),
                'enviado_em' => now(),
            ]);

            if (in_array($os->status, [StatusOS::RECEBIDO, StatusOS::EM_DIAGNOSTICO], true)) {
                // Avança pelo fluxo até aguardando aprovação.
                if ($os->status === StatusOS::RECEBIDO) {
                    $os = $this->transicao->transicionar($os, StatusOS::EM_DIAGNOSTICO, $usuario, __('Quote prepared.'));
                }
                $this->transicao->transicionar($os, StatusOS::AGUARDANDO_APROVACAO, $usuario, __('Quote sent to the customer.'));
            } elseif ($os->status !== StatusOS::AGUARDANDO_APROVACAO) {
                throw ValidationException::withMessages([
                    'orcamento' => __('A quote can only be sent while the order is in diagnosis or awaiting approval.'),
                ]);
            }

            return $versao->refresh();
        });
    }

    /**
     * @return array{versao: VersaoOrcamento, os: OrdemServico}
     */
    public function decidirPublico(string $token, string $decisao, ?string $ip, ?string $userAgent): array
    {
        if (! in_array($decisao, ['aprovar', 'recusar'], true)) {
            throw ValidationException::withMessages(['decisao' => __('Invalid decision.')]);
        }

        return DB::transaction(function () use ($token, $decisao, $ip, $userAgent): array {
            $versao = VersaoOrcamento::query()
                ->where('token_publico', LinkAssinado::hash($token))
                ->lockForUpdate()
                ->first();

            if ($versao === null) {
                throw ValidationException::withMessages(['link' => __('This quote link is not valid.')]);
            }

            if ($versao->decidida()) {
                throw ValidationException::withMessages(['link' => __('This quote has already been answered.')]);
            }

            if ($versao->status !== VersaoOrcamento::STATUS_ENVIADO) {
                throw ValidationException::withMessages(['link' => __('This quote link is no longer valid.')]);
            }

            if ($versao->tokenExpirado()) {
                throw ValidationException::withMessages(['link' => __('This quote link has expired. Ask the workshop for a new quote.')]);
            }

            $os = OrdemServico::query()->lockForUpdate()->findOrFail($versao->ordem_servico_id);

            if ($os->status !== StatusOS::AGUARDANDO_APROVACAO) {
                throw ValidationException::withMessages(['link' => __('This order is not awaiting approval right now.')]);
            }

            $vigente = $os->versoesOrcamento()
                ->where('status', VersaoOrcamento::STATUS_ENVIADO)
                ->orderByDesc('numero_versao')
                ->first();

            if ($vigente === null || $vigente->id !== $versao->id) {
                throw ValidationException::withMessages(['link' => __('This quote link is no longer the current version.')]);
            }

            $statusVersao = $decisao === 'aprovar' ? VersaoOrcamento::STATUS_APROVADO : VersaoOrcamento::STATUS_RECUSADO;
            $versao->update([
                'status' => $statusVersao,
                'decidido_em' => now(),
                'decidido_ip' => $ip,
                'decidido_user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
            ]);

            $statusOS = $decisao === 'aprovar' ? StatusOS::APROVADO : StatusOS::RECUSADO;
            $nota = $decisao === 'aprovar'
                ? __('Quote approved by the customer through the link.')
                : __('Quote declined by the customer through the link.');

            $os = $this->transicao->transicionar($os, $statusOS, null, $nota);

            return ['versao' => $versao->refresh(), 'os' => $os];
        });
    }

    private function invalidarVersoesVigentes(OrdemServico $os, ?int $excetoId = null): void
    {
        $query = $os->versoesOrcamento()->where('status', VersaoOrcamento::STATUS_ENVIADO);
        if ($excetoId !== null) {
            $query->where('id', '!=', $excetoId);
        }
        $query->update([
            'status' => VersaoOrcamento::STATUS_INVALIDADO,
        ]);
    }
}
