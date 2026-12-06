<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Turma;
use App\Models\User;
use App\Policies\Concerns\MembroDaAcademia;

/** Quem cria e muda turma é dono ou gestor; a recepção consulta e inscreve alunos no balcão. */
class TurmaPolicy
{
    use MembroDaAcademia;

    public function viewAny(User $user): bool
    {
        return $this->opera($user);
    }

    public function view(User $user, Turma $turma): bool
    {
        return $this->opera($user, $turma->academia_id);
    }

    public function create(User $user): bool
    {
        return $this->administra($user);
    }

    public function update(User $user, Turma $turma): bool
    {
        return $this->administra($user, $turma->academia_id);
    }

    public function inscrever(User $user, Turma $turma): bool
    {
        return $this->opera($user, $turma->academia_id);
    }
}
