<?php

namespace App\Policies;

use App\Models\Cliente;
use App\Models\User;
use App\Policies\Concerns\VerificaLoja;

class ClientePolicy
{
    use VerificaLoja;

    public function viewAny(User $user): bool
    {
        return $user->loja_id !== null;
    }

    public function view(User $user, Cliente $cliente): bool
    {
        return $this->mesmaLoja($user, $cliente);
    }

    public function create(User $user): bool
    {
        return $user->loja_id !== null;
    }

    public function update(User $user, Cliente $cliente): bool
    {
        return $this->mesmaLoja($user, $cliente);
    }
}
