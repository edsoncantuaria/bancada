<?php

namespace App\Services;

use App\Domain\OS\StatusOS;
use App\Models\EventoOS;
use App\Models\OrdemServico;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransicaoOSService
{
    public function __construct(private readonly ?EstoquePecaService $estoque = null) {}

    /**
     * @param  array<string, mixed>  $atributosExtras
     */
    public function transicionar(OrdemServico $os, string $para, ?User $usuario, ?string $nota = null, array $atributosExtras = []): OrdemServico
    {
        $de = $os->status;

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

        // Trava v1: para marcar como 06 Pronto após conserto, os 6 testes finais do checklist de saída são obrigatórios.
        if ($para === StatusOS::PRONTO && $de === StatusOS::EM_CONSERTO && ! $os->checklistSaidaCompleto()) {
            throw ValidationException::withMessages([
                'checklist_saida' => 'Conclua os 6 testes do checklist de saída antes de marcar a OS como Pronto.',
            ]);
        }

        return DB::transaction(function () use ($os, $de, $para, $usuario, $nota, $atributosExtras): OrdemServico {
            $dados = array_merge($atributosExtras, ['status' => $para]);

            if ($para === StatusOS::CANCELADO) {
                $dados['motivo_cancelamento'] = $nota;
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

            if ($para === StatusOS::PRONTO && $de === StatusOS::EM_CONSERTO) {
                ($this->estoque ?? app(EstoquePecaService::class))->baixarAutomaticoAoPronto($os, $usuario);
            }

            return $os->refresh();
        });
    }
}
