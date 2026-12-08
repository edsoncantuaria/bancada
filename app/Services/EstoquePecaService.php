<?php

namespace App\Services;

use App\Models\MovimentacaoPeca;
use App\Models\OrdemServico;
use App\Models\Peca;
use App\Models\User;
use App\Models\VersaoOrcamento;
use Illuminate\Support\Facades\DB;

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

    public function baixarAutomaticoAoPronto(OrdemServico $os, ?User $usuario = null): void
    {
        $versao = $os->versoesOrcamento()
            ->whereIn('status', [VersaoOrcamento::STATUS_APROVADO, VersaoOrcamento::STATUS_ENVIADO])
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
            $novoSaldo = max(0, $peca->saldo - $qtd);
            $peca->update(['saldo' => $novoSaldo]);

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
    }
}
