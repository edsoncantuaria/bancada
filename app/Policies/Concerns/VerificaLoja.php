<?php

namespace App\Policies\Concerns;

use App\Models\User;

trait VerificaLoja
{
    private function mesmaLoja(User $user, mixed $model): bool
    {
        $lojaId = $model->loja_id ?? null;

        return $user->loja_id !== null && $lojaId !== null && (int) $user->loja_id === (int) $lojaId;
    }
}
