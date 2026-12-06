<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Contrato;
use App\Models\User;
use App\Policies\Concerns\MembroDaAcademia;

/** O contrato é atendimento de balcão: qualquer membro da equipe gera, lê e registra o aceite. O modelo, não: é do dono. */
class ContratoPolicy
{
    use MembroDaAcademia;

    public function view(User $user, Contrato $contrato): bool
    {
        return $this->opera($user, $contrato->academia_id);
    }

    public function create(User $user): bool
    {
        return $this->opera($user);
    }

    public function aceitar(User $user, Contrato $contrato): bool
    {
        return $this->opera($user, $contrato->academia_id);
    }
}
