<?php

namespace App\Services;

use App\Models\MovimentacaoPeca;
use App\Models\OrdemServico;
use App\Models\Peca;
use App\Models\User;
use App\Models\VersaoOrcamento;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EstoquePecaService
{
    public function registrarEntrada(Peca $peca, int $quantidade, ?User $usuario, ?string $referencia = null): MovimentacaoPeca
    {
        return DB::transaction(function () use ($peca, $quantidade, $usuario, $referencia): MovimentacaoPeca {
            $locked = Peca::query()->lockForUpdate()->findOrFail($peca->id);
            $locked->increment('saldo', $quantidade);

            return MovimentacaoPeca::query()->create([
                'loja_id' => $locked->loja_id,
                'peca_id' => $locked->id,
                'usuario_id' => $usuario?->id,
                'tipo' => MovimentacaoPeca::TIPO_ENTRADA,
                'quantidade' => $quantidade,
                'referencia' => $referencia ?: 'Entrada manual',
            ]);
        });
    }

    public function registrarAjuste(Peca $peca, int $delta, string $motivo, ?User $usuario): MovimentacaoPeca
    {
        $motivo = trim($motivo);
        if ($delta === 0) {
            throw ValidationException::withMessages(['quantidade' => 'Informe uma quantidade diferente de zero para o ajuste.']);
        }
        if ($motivo === '') {
            throw ValidationException::withMessages(['motivo' => 'Informe o motivo do ajuste de estoque.']);
        }

        return DB::transaction(function () use ($peca, $delta, $motivo, $usuario): MovimentacaoPeca {
            $locked = Peca::query()->lockForUpdate()->findOrFail($peca->id);
            $novoSaldo = $locked->saldo + $delta;
            if ($novoSaldo < 0) {
                throw ValidationException::withMessages([
                    'quantidade' => "Não há saldo suficiente em {$locked->sku} (saldo atual: {$locked->saldo} un.).",
                ]);
            }

            $locked->update(['saldo' => $novoSaldo]);

            return MovimentacaoPeca::query()->create([
                'loja_id' => $locked->loja_id,
                'peca_id' => $locked->id,
                'usuario_id' => $usuario?->id,
                'tipo' => MovimentacaoPeca::TIPO_AJUSTE,
                'quantidade' => $delta,
                'referencia' => $motivo,
            ]);
        });
    }

    public function reservarParaOS(OrdemServico $os, ?User $usuario = null): void
    {
        $versao = $os->versoesOrcamento()
            ->where('status', VersaoOrcamento::STATUS_APROVADO)
            ->orderByDesc('numero_versao')
            ->with('itens')
            ->first();

        if ($versao === null) {
            return;
        }

        foreach ($versao->itens as $item) {
            if ($item->peca_id === null) {
                continue;
            }

            $jaReservada = MovimentacaoPeca::query()
                ->where('ordem_servico_id', $os->id)
                ->where('peca_id', $item->peca_id)
                ->where('tipo', MovimentacaoPeca::TIPO_RESERVA)
                ->exists();

            if ($jaReservada) {
                continue;
            }

            MovimentacaoPeca::query()->create([
                'loja_id' => $os->loja_id,
                'peca_id' => $item->peca_id,
                'ordem_servico_id' => $os->id,
                'usuario_id' => $usuario?->id,
                'tipo' => MovimentacaoPeca::TIPO_RESERVA,
                'quantidade' => 0,
                'referencia' => $os->numeroFormatado().' (Aprovado)',
            ]);
        }
    }

    /**
     * @return list<string>
     */
    public function baixarAutomaticoAoPronto(OrdemServico $os, ?User $usuario = null): array
    {
        $avisos = [];
        $versao = $os->versoesOrcamento()
            ->whereIn('status', [VersaoOrcamento::STATUS_APROVADO, VersaoOrcamento::STATUS_ENVIADO])
            ->orderByDesc('numero_versao')
            ->with('itens')
            ->first();

        if ($versao === null) {
            return $avisos;
        }

        foreach ($versao->itens as $item) {
            if ($item->peca_id === null) {
                continue;
            }

            $jaBaixada = MovimentacaoPeca::query()
                ->where('ordem_servico_id', $os->id)
                ->where('peca_id', $item->peca_id)
                ->where('tipo', MovimentacaoPeca::TIPO_BAIXA_AUTOMATICA)
                ->exists();

            if ($jaBaixada) {
                continue;
            }

            $peca = Peca::query()
                ->where('loja_id', $os->loja_id)
                ->lockForUpdate()
                ->find($item->peca_id);

            if ($peca === null) {
                continue;
            }

            $qtd = max(1, (int) $item->quantidade);
            $saldoAnterior = (int) $peca->saldo;
            $novoSaldo = max(0, $saldoAnterior - $qtd);
            $peca->update(['saldo' => $novoSaldo]);

            if ($saldoAnterior < $qtd) {
                $avisos[] = "Estoque insuficiente de {$peca->sku} ({$peca->nome}): saldo anterior {$saldoAnterior}, baixa de {$qtd} un. (saldo zerado; registre reposição).";
            }

            MovimentacaoPeca::query()->create([
                'loja_id' => $os->loja_id,
                'peca_id' => $peca->id,
                'ordem_servico_id' => $os->id,
                'usuario_id' => $usuario?->id,
                'tipo' => MovimentacaoPeca::TIPO_BAIXA_AUTOMATICA,
                'quantidade' => -$qtd,
                'referencia' => $os->numeroFormatado().' (Pronto)',
            ]);
        }

        return $avisos;
    }
}
