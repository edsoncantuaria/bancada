<?php

namespace App\Policies;

use App\Models\Peca;
use App\Models\User;
use App\Policies\Concerns\VerificaLoja;

class PecaPolicy
{
    use VerificaLoja;

    public function viewAny(User $user): bool
    {
        return $user->loja_id !== null && $user->ativo;
    }

    public function view(User $user, Peca $peca): bool
    {
        return $this->mesmaLoja($user, $peca);
    }

    public function create(User $user): bool
    {
        return $user->loja_id !== null && $user->ativo;
    }

    public function update(User $user, Peca $peca): bool
    {
        return $this->mesmaLoja($user, $peca);
    }
}
