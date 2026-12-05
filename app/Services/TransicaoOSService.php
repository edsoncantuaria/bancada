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

            return $os->refresh();
        });
    }
}
