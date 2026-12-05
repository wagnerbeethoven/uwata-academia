<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Matricula;
use App\Models\User;
use App\Policies\Concerns\MembroDaAcademia;

class MatriculaPolicy
{
    use MembroDaAcademia;

    public function viewAny(User $user): bool
    {
        return $this->opera($user);
    }

    public function view(User $user, Matricula $matricula): bool
    {
        return $this->opera($user, $matricula->academia_id);
    }

    public function create(User $user): bool
    {
        return $this->opera($user);
    }

    /** Telefone de contato: a recepção atualiza no atendimento. */
    public function contato(User $user, Matricula $matricula): bool
    {
        return $this->opera($user, $matricula->academia_id);
    }

    public function update(User $user, Matricula $matricula): bool
    {
        return $this->administra($user, $matricula->academia_id);
    }
}
