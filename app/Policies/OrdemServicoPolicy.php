<?php

namespace App\Policies;

use App\Models\OrdemServico;
use App\Models\User;
use App\Policies\Concerns\VerificaLoja;

class OrdemServicoPolicy
{
    use VerificaLoja;

    public function viewAny(User $user): bool
    {
        return $user->loja_id !== null;
    }

    public function view(User $user, OrdemServico $ordemServico): bool
    {
        return $this->mesmaLoja($user, $ordemServico);
    }

    public function create(User $user): bool
    {
        return $user->loja_id !== null && in_array($user->papel, [User::PAPEL_DONO, User::PAPEL_ATENDENTE], true);
    }

    public function update(User $user, OrdemServico $ordemServico): bool
    {
        return $this->mesmaLoja($user, $ordemServico);
    }

    public function transicionar(User $user, OrdemServico $ordemServico): bool
    {
        return $this->mesmaLoja($user, $ordemServico);
    }

    public function orcar(User $user, OrdemServico $ordemServico): bool
    {
        return $this->mesmaLoja($user, $ordemServico) && in_array($user->papel, [User::PAPEL_DONO, User::PAPEL_TECNICO], true);
    }

    public function entregar(User $user, OrdemServico $ordemServico): bool
    {
        return $this->mesmaLoja($user, $ordemServico) && in_array($user->papel, [User::PAPEL_DONO, User::PAPEL_ATENDENTE], true);
    }
}
