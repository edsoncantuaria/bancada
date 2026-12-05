<?php

namespace App\Services;

use App\Models\OrdemServico;
use Illuminate\Support\Facades\DB;

class NumeroOSService
{
    /**
     * Reserva o próximo número de OS para a loja dentro de uma transação com lock.
     *
     * @template T
     *
     * @param  callable(int): T  $callback
     * @return T
     */
    public function reservar(int $lojaId, callable $callback): mixed
    {
        return DB::transaction(function () use ($lojaId, $callback) {
            $maximo = OrdemServico::query()
                ->where('loja_id', $lojaId)
                ->lockForUpdate()
                ->max('numero');

            return $callback(((int) $maximo) + 1);
        });
    }
}
