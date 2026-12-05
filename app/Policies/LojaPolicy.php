<?php

namespace App\Policies;

use App\Models\Loja;
use App\Models\User;

class LojaPolicy
{
    public function view(User $user, Loja $loja): bool
    {
        return $user->loja_id !== null && (int) $user->loja_id === (int) $loja->id;
    }

    public function update(User $user, Loja $loja): bool
    {
        return $user->ehDono() && $this->view($user, $loja);
    }

    public function verRelatorios(User $user, Loja $loja): bool
    {
        return $user->ehDono() && $this->view($user, $loja);
    }

    public function gerenciarEquipe(User $user, Loja $loja): bool
    {
        return $user->ehDono() && $this->view($user, $loja);
    }
}
