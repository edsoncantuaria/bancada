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

    /** Aprovar ou recusar o orçamento no balcão é decisão comercial do cliente, não trabalho do técnico. */
    public function decidirOrcamento(User $user, OrdemServico $ordemServico): bool
    {
        return $this->entregar($user, $ordemServico);
    }

    public function orcar(User $user, OrdemServico $ordemServico): bool
    {
        return $this->mesmaLoja($user, $ordemServico) && in_array($user->papel, [User::PAPEL_DONO, User::PAPEL_TECNICO], true);
    }

    public function entregar(User $user, OrdemServico $ordemServico): bool
    {
        return $this->mesmaLoja($user, $ordemServico) && in_array($user->papel, [User::PAPEL_DONO, User::PAPEL_ATENDENTE], true);
    }

    public function receber(User $user, OrdemServico $ordemServico): bool
    {
        return $this->entregar($user, $ordemServico);
    }

    public function renovarLink(User $user, OrdemServico $ordemServico): bool
    {
        return $this->entregar($user, $ordemServico);
    }

    public function estornar(User $user, OrdemServico $ordemServico): bool
    {
        return $this->mesmaLoja($user, $ordemServico) && $user->papel === User::PAPEL_DONO;
    }

    public function diagnosticar(User $user, OrdemServico $ordemServico): bool
    {
        return $this->mesmaLoja($user, $ordemServico);
    }
}
